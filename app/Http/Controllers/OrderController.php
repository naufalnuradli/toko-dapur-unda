<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderStockService;
use App\Services\XenditService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderController extends Controller
{
    public function store(
        CheckoutRequest $request,
        XenditService $xendit,
        OrderStockService $stock,
    ): JsonResponse|RedirectResponse {
        abort_unless(auth()->check(), 401);

        $customerId = auth()->id();
        abort_unless($customerId !== null, 401);

        $validated = $request->validated();
        $idempotencyKey = $validated['idempotency_key'];

        $order = Order::query()
            ->where('checkout_idempotency_key', $idempotencyKey)
            ->first();

        if ($order !== null && $order->user_id !== $customerId) {
            return response()->json(['message' => 'Kunci permintaan checkout tidak valid.'], 409);
        }

        if ($order !== null && $this->isTerminalCheckoutOrder($order)) {
            return response()->json([
                'message' => 'Pesanan sebelumnya telah berakhir. Silakan buat pesanan baru.',
            ], 409);
        }

        $cart = Validator::make(
            ['items' => $request->input('items')],
            [
                'items' => ['required', 'array', 'list', 'min:1', 'max:50'],
                'items.*' => ['required', 'array:slug,quantity'],
                'items.*.slug' => ['required', 'string', 'max:255', 'distinct:strict'],
                'items.*.quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            ],
            [
                'items.required' => 'Keranjang tidak boleh kosong.',
                'items.array' => 'Format keranjang tidak valid.',
                'items.*.slug.distinct' => 'Produk yang sama tidak boleh muncul lebih dari sekali.',
                'items.*.quantity.integer' => 'Jumlah produk harus berupa bilangan bulat.',
                'items.*.quantity.min' => 'Jumlah minimal setiap produk adalah satu.',
            ],
        )->validate();

        $items = $cart['items'];
        $slugs = array_column($items, 'slug');
        $now = now('Asia/Jakarta');
        $pickupDate = $now->lessThanOrEqualTo($now->copy()->setTime(16, 0))
            ? $now->toDateString()
            : $now->addDay()->toDateString();
        $paymentMethod = $validated['payment_method'];
        $isExistingOrder = $order !== null;

        try {
            $order ??= DB::transaction(function () use (
                $customerId,
                $validated,
                $items,
                $slugs,
                $pickupDate,
                $now,
                $paymentMethod,
                $idempotencyKey,
            ): Order {
                $existingOrder = Order::query()
                    ->where('checkout_idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingOrder !== null) {
                    if ($existingOrder->user_id !== $customerId) {
                        throw ValidationException::withMessages([
                            'checkout' => 'Kunci permintaan checkout tidak valid.',
                        ]);
                    }

                    return $existingOrder;
                }

                $products = Product::query()
                    ->whereIn('slug', $slugs)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('slug');

                $missingSlugs = array_diff($slugs, $products->keys()->all());
                if ($missingSlugs !== []) {
                    throw ValidationException::withMessages([
                        'items' => 'Satu atau lebih produk tidak lagi tersedia.',
                    ]);
                }

                $orderItems = [];
                $totalAmount = 0;

                foreach ($items as $index => $item) {
                    $product = $products->get($item['slug']);
                    $quantity = (int) $item['quantity'];

                    if ($product->stock < $quantity) {
                        throw ValidationException::withMessages([
                            "items.{$index}.quantity" => "Stok {$product->name} tidak mencukupi.",
                        ]);
                    }

                    $unitPrice = (int) $product->price;
                    if ($unitPrice > 0 && $quantity > intdiv(PHP_INT_MAX, $unitPrice)) {
                        throw ValidationException::withMessages([
                            "items.{$index}.quantity" => 'Nilai pesanan melebihi batas yang dapat diproses.',
                        ]);
                    }

                    $subtotal = $unitPrice * $quantity;
                    if ($totalAmount > PHP_INT_MAX - $subtotal) {
                        throw ValidationException::withMessages([
                            'items' => 'Total pesanan melebihi batas yang dapat diproses.',
                        ]);
                    }

                    $totalAmount += $subtotal;
                    $orderItems[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'unit_price' => $unitPrice,
                        'quantity' => $quantity,
                        'subtotal' => $subtotal,
                    ];
                }

                $isCashPayment = $paymentMethod === 'cash';
                $order = Order::query()->create([
                    'user_id' => $customerId,
                    'customer_name' => $validated['name'],
                    'customer_whatsapp' => $validated['whatsapp'],
                    'pickup_date' => $pickupDate,
                    'pickup_opens_at' => '07:00:00',
                    'pickup_closes_at' => '20:00:00',
                    'payment_method' => $paymentMethod,
                    'order_status' => $isCashPayment
                        ? Order::STATUS_AWAITING_PROCESSING
                        : Order::STATUS_AWAITING_PAYMENT,
                    'payment_status' => $isCashPayment
                        ? Order::PAYMENT_STATUS_UNPAID
                        : Order::PAYMENT_STATUS_PENDING,
                    'total_amount' => $totalAmount,
                    'checkout_idempotency_key' => $idempotencyKey,
                    'payment_expires_at' => $isCashPayment ? null : $now->copy()->utc()->addMinutes(15),
                ]);

                foreach ($orderItems as $orderItem) {
                    $order->items()->create($orderItem);
                }

                foreach ($items as $item) {
                    $product = $products->get($item['slug']);
                    $product->stock -= (int) $item['quantity'];
                    $product->save();
                }

                Notification::query()->create([
                    'user_id' => $customerId,
                    'order_id' => $order->id,
                    'title' => "Pesanan #{$order->id} Berhasil Dibuat",
                    'message' => $isCashPayment
                        ? 'Pesanan Anda dengan metode Tunai di Toko (Rp '.number_format($totalAmount, 0, ',', '.').') telah diterima dan masuk antrean outlet.'
                        : 'Pesanan Anda (Rp '.number_format($totalAmount, 0, ',', '.').') berhasil dibuat. Selesaikan pembayaran Xendit agar pesanan segera diproses.',
                    'type' => Notification::TYPE_ORDER_CREATED,
                    'action_url' => '/pesanan',
                ]);

                $adminIds = User::query()
                    ->where('role', 'admin')
                    ->pluck('id');

                $formattedTotal = number_format($totalAmount, 0, ',', '.');
                $adminOrderUrl = route('admin.orders.show', $order, false);

                foreach ($adminIds as $adminId) {
                    Notification::query()->create([
                        'user_id' => $adminId,
                        'order_id' => $order->id,
                        'title' => 'Pesanan Baru Masuk',
                        'message' => "Pesanan baru #{$order->id} dari {$order->customer_name} sebesar Rp {$formattedTotal} menunggu konfirmasi.",
                        'type' => Notification::TYPE_NEW_ORDER,
                        'action_url' => $adminOrderUrl,
                    ]);
                }

                return $order;
            }, attempts: 3);
        } catch (QueryException $exception) {
            $order = Order::query()
                ->where('checkout_idempotency_key', $idempotencyKey)
                ->first();

            if ($order === null || $order->user_id !== $customerId) {
                throw $exception;
            }

            $isExistingOrder = true;
        }

        if ($this->isTerminalCheckoutOrder($order)) {
            return response()->json([
                'message' => 'Pesanan sebelumnya telah berakhir. Silakan buat pesanan baru.',
            ], 409);
        }

        if ($order->payment_method !== 'cash' && $order->payment_status === Order::PAYMENT_STATUS_PENDING) {
            try {
                $invoiceUrl = $order->xendit_invoice_url ?? $xendit->createInvoice($order);
            } catch (Throwable $exception) {
                report($exception);

                $stockWasReleased = DB::transaction(function () use ($order, $stock): bool {
                    $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

                    if (
                        $lockedOrder->payment_status !== Order::PAYMENT_STATUS_PAID
                        && $lockedOrder->order_status !== Order::STATUS_CANCELLED
                    ) {
                        $stock->restoreReservedStock($lockedOrder);
                        $lockedOrder->order_status = Order::STATUS_CANCELLED;
                        $lockedOrder->payment_status = Order::PAYMENT_STATUS_FAILED;
                        $lockedOrder->checkout_idempotency_key = null;
                        $lockedOrder->save();

                        return true;
                    }

                    return false;
                }, attempts: 3);

                if (! $stockWasReleased) {
                    return response()->json([
                        'message' => 'Status pesanan berubah saat pembayaran disiapkan. Periksa halaman status pesanan sebelum mencoba kembali.',
                    ], 409);
                }

                return response()->json([
                    'message' => 'Layanan pembayaran sedang tidak tersedia. Stok telah dilepas; silakan coba lagi.',
                ], 502);
            }

            $order = DB::transaction(function () use ($order, $invoiceUrl): Order {
                $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

                if (
                    $lockedOrder->order_status !== Order::STATUS_CANCELLED
                    && $lockedOrder->payment_status === Order::PAYMENT_STATUS_PENDING
                    && $lockedOrder->xendit_invoice_url === null
                ) {
                    $lockedOrder->xendit_invoice_url = $invoiceUrl;
                    $lockedOrder->save();
                }

                return $lockedOrder;
            }, attempts: 3);

            if ($order->xendit_invoice_url !== null) {
                if (! $request->expectsJson()) {
                    return redirect()->away($order->xendit_invoice_url);
                }

                return response()->json([
                    'order_id' => $order->id,
                    'order_status' => $order->order_status,
                    'payment_status' => $order->payment_status,
                    'total_amount' => $order->total_amount,
                    'pickup_date' => $order->pickup_date->toDateString(),
                    'invoice_url' => $order->xendit_invoice_url,
                ], $isExistingOrder ? 200 : 201);
            }
        }

        return response()->json([
            'order_id' => $order->id,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
            'total_amount' => $order->total_amount,
            'pickup_date' => $order->pickup_date->toDateString(),
        ], $isExistingOrder ? 200 : 201);
    }

    private function isTerminalCheckoutOrder(Order $order): bool
    {
        return $order->order_status === Order::STATUS_CANCELLED
            || in_array($order->payment_status, [
                Order::PAYMENT_STATUS_EXPIRED,
                Order::PAYMENT_STATUS_FAILED,
            ], true);
    }
}
