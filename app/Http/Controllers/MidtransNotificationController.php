<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderStockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MidtransNotificationController extends Controller
{
    public function __invoke(
        Request $request,
        MidtransService $midtrans,
        OrderStockService $stock,
    ): JsonResponse {
        $rawOrderId = $request->input('order_id');
        if (is_string($rawOrderId) && str_starts_with($rawOrderId, 'payment_notif_test_')) {
            Log::info('Midtrans test notification acknowledged.', [
                'order_id' => $rawOrderId,
                'transaction_status' => $request->input('transaction_status'),
            ]);

            return response()->json([
                'status' => 'ok',
                'message' => 'Test notification acknowledged.',
                'order_id' => $rawOrderId,
            ]);
        }

        $notification = Validator::make($request->all(), [
            'order_id' => ['required', 'string', 'max:100'],
            'transaction_id' => ['required', 'string', 'max:255'],
            'transaction_status' => ['required', 'string', 'in:settlement,capture,pending,deny,cancel,expire,refund,partial_refund'],
            'status_code' => ['required', 'string', 'max:3'],
            'gross_amount' => ['required', 'string', 'regex:/^[0-9]+(?:\.[0-9]{1,2})?$/', 'max:32'],
            'signature_key' => ['required', 'string', 'size:128'],
            'payment_type' => ['required', 'string', 'max:50'],
            'fraud_status' => ['nullable', 'string', 'max:50'],
            'va_numbers' => ['sometimes', 'array'],
            'va_numbers.*.bank' => ['required_with:va_numbers', 'string', 'max:20'],
        ])->validate();

        abort_unless($midtrans->hasValidNotificationSignature($notification), 403);

        $order = DB::transaction(function () use ($notification, $stock): ?Order {
            $order = Order::query()
                ->where('midtrans_order_id', $notification['order_id'])
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                return null;
            }

            if (
                $order->midtrans_order_id !== $notification['order_id']
                || ! in_array($order->payment_method, ['qris', 'bri_va'], true)
                || number_format($order->total_amount, 2, '.', '') !== number_format((float) $notification['gross_amount'], 2, '.', '')
                || ! $this->matchesPaymentMethod($order, $notification)
            ) {
                throw ValidationException::withMessages([
                    'notification' => 'Notifikasi pembayaran tidak sesuai dengan pesanan.',
                ]);
            }

            if (
                $order->midtrans_transaction_id !== null
                && $order->midtrans_transaction_id !== $notification['transaction_id']
            ) {
                throw ValidationException::withMessages([
                    'notification' => 'ID transaksi Midtrans tidak cocok dengan pesanan.',
                ]);
            }

            $transactionStatus = $notification['transaction_status'];
            $fraudStatus = strtolower((string) ($notification['fraud_status'] ?? ''));

            if (
                in_array($transactionStatus, ['settlement', 'capture'], true)
                && $notification['status_code'] !== '200'
            ) {
                throw ValidationException::withMessages([
                    'notification' => 'Status transaksi sukses tidak valid.',
                ]);
            }

            if ($order->payment_status === Order::PAYMENT_STATUS_REFUNDED) {
                return $order;
            }

            if (in_array($transactionStatus, ['refund', 'partial_refund'], true)) {
                if ($order->payment_status === Order::PAYMENT_STATUS_PAID) {
                    $order->payment_status = Order::PAYMENT_STATUS_REFUNDED;
                }
            } elseif (
                $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept')
            ) {
                $order->payment_status = Order::PAYMENT_STATUS_PAID;
                if ($order->order_status === Order::STATUS_AWAITING_PAYMENT) {
                    $order->order_status = Order::STATUS_AWAITING_PROCESSING;
                }
            } elseif (
                in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)
                || ($transactionStatus === 'capture' && $fraudStatus === 'deny')
            ) {
                if (! in_array($order->payment_status, [
                    Order::PAYMENT_STATUS_PAID,
                    Order::PAYMENT_STATUS_REFUNDED,
                    Order::PAYMENT_STATUS_FAILED,
                    Order::PAYMENT_STATUS_EXPIRED,
                ], true)) {
                    $order->payment_status = $transactionStatus === 'expire'
                        ? Order::PAYMENT_STATUS_EXPIRED
                        : Order::PAYMENT_STATUS_FAILED;

                    if ($order->order_status !== Order::STATUS_CANCELLED) {
                        $stock->restoreReservedStock($order);
                        $order->order_status = Order::STATUS_CANCELLED;
                    }
                }
            }

            $order->midtrans_transaction_id = $notification['transaction_id'];
            $order->save();

            return $order;
        }, attempts: 3);

        if ($order === null) {
            Log::info('Midtrans notification ignored because order was not found.', [
                'order_id' => $notification['order_id'],
                'transaction_status' => $notification['transaction_status'],
            ]);

            return response()->json([
                'status' => 'ignored',
                'message' => 'Order not found; notification acknowledged.',
                'order_id' => $notification['order_id'],
            ]);
        }

        return response()->json([
            'order_id' => $order->id,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
        ]);
    }

    /**
     * @param  array<string, mixed>  $notification
     */
    private function matchesPaymentMethod(Order $order, array $notification): bool
    {
        if ($order->payment_method === 'qris') {
            return $notification['payment_type'] === 'qris';
        }

        if ($order->payment_method !== 'bri_va' || $notification['payment_type'] !== 'bank_transfer') {
            return false;
        }

        foreach ($notification['va_numbers'] ?? [] as $virtualAccount) {
            if (strtolower($virtualAccount['bank'] ?? '') === 'bri') {
                return true;
            }
        }

        return false;
    }
}
