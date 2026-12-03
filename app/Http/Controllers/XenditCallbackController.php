<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Order;
use App\Services\OrderStockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class XenditCallbackController extends Controller
{
    public function __invoke(Request $request, OrderStockService $stock): JsonResponse
    {
        $callbackToken = config('services.xendit.callback_token');

        abort_unless(
            is_string($callbackToken)
            && $callbackToken !== ''
            && hash_equals($callbackToken, (string) $request->header('x-callback-token')),
            403,
        );

        $callback = Validator::make($request->all(), [
            'external_id' => ['required', 'string', 'regex:/^order-([1-9][0-9]*)-([1-9][0-9]*)$/', 'max:100'],
            'status' => ['required', 'string', 'in:PAID,EXPIRED,FAILED'],
        ])->validate();

        preg_match('/^order-([1-9][0-9]*)-([1-9][0-9]*)$/', $callback['external_id'], $matches);
        $orderId = (int) $matches[1];

        $order = DB::transaction(function () use ($callback, $orderId, $stock): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $expectedExternalId = 'order-'.$order->id.'-'.$order->created_at->timestamp;

            if (! hash_equals($expectedExternalId, $callback['external_id'])) {
                throw ValidationException::withMessages([
                    'external_id' => 'Referensi invoice tidak sesuai dengan pesanan.',
                ]);
            }

            if ($callback['status'] === 'PAID') {
                if ($order->payment_status !== Order::PAYMENT_STATUS_PAID) {
                    $order->payment_status = Order::PAYMENT_STATUS_PAID;

                    if ($order->order_status === Order::STATUS_AWAITING_PAYMENT) {
                        $order->order_status = Order::STATUS_AWAITING_PROCESSING;
                    }

                    $order->save();

                    if ($order->user_id !== null) {
                        Notification::query()->create([
                            'user_id' => $order->user_id,
                            'order_id' => $order->id,
                            'title' => "Pembayaran Pesanan #{$order->id} Lunas",
                            'message' => 'Pembayaran Xendit sebesar Rp '.number_format($order->total_amount, 0, ',', '.').' telah dikonfirmasi. Pesanan Anda segera diproses.',
                            'type' => Notification::TYPE_PAYMENT_CONFIRMED,
                            'action_url' => '/pesanan',
                        ]);
                    }
                }

                return $order;
            }

            if (! in_array($order->payment_status, [
                Order::PAYMENT_STATUS_PAID,
                Order::PAYMENT_STATUS_REFUNDED,
                Order::PAYMENT_STATUS_FAILED,
                Order::PAYMENT_STATUS_EXPIRED,
            ], true)) {
                $order->payment_status = $callback['status'] === 'EXPIRED'
                    ? Order::PAYMENT_STATUS_EXPIRED
                    : Order::PAYMENT_STATUS_FAILED;

                if ($order->order_status !== Order::STATUS_CANCELLED) {
                    $stock->restoreReservedStock($order);
                    $order->order_status = Order::STATUS_CANCELLED;
                }

                $order->save();
            }

            return $order;
        }, attempts: 3);

        return response()->json([
            'order_id' => $order->id,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
        ]);
    }
}
