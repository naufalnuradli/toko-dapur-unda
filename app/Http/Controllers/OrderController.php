<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Cart;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\MidtransService;
use App\Services\OrderStockService;
use Carbon\CarbonImmutable;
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
        MidtransService $midtrans,
        OrderStockService $stock,
        CartService $cartService,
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

        if ($order === null) {
            $activeOrder = Order::activeForUser($customerId);

            if ($activeOrder !== null) {
                $orderCode = $activeOrder->orderCode();
                $orderUrl = route('orders.show', $activeOrder);
                $message = 'Anda masih memiliki pesanan aktif yang sedang diproses. Selesaikan pesanan tersebut terlebih dahulu sebelum membuat pesanan baru.';

                if ($request->expectsJson() || $request->wantsJson()) {
                    return response()->json([
                        'code' => 'ACTIVE_ORDER_EXISTS',
                        'message' => $message,
                        'order_code' => $orderCode,
                        'order_url' => $orderUrl,
                        'active_order_id' => $activeOrder->id,
                        'active_order_code' => $orderCode,
                        'active_order_url' => $orderUrl,
                        'errors' => [
                            'active_order' => [$message],
                        ],
                    ], 422);
                }

                return redirect()->back()->with('active_order_modal', [
                    'order_code' => $orderCode,
                    'order_url' => $orderUrl,
                ]);
            }
        }

        $rawItems = $request->has('items')
            ? $request->input('items')
            : array_map(
                static fn (array $item): array => [
                    'slug' => $item['slug'],
                    'quantity' => $item['quantity'],
                ],
                $cartService->getItems($request->user()),
            );

        $cart = Validator::make(
            ['items' => $rawItems],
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

                $activeOrder = Order::query()
                    ->where('user_id', $customerId)
                    ->active()
                    ->lockForUpdate()
                    ->latest()
                    ->first();

                if ($activeOrder !== null) {
                    throw ValidationException::withMessages([
                        'active_order' => "Anda masih memiliki pesanan aktif ({$activeOrder->orderCode()}) yang sedang berjalan. Selesaikan pesanan tersebut terlebih dahulu sebelum membuat pesanan baru.",
                    ]);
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

                if (! $isCashPayment) {
                    $order->midtrans_order_id = 'DUNDA-'.$order->id;
                    $order->save();
                }

                Notification::query()->create([
                    'user_id' => $customerId,
                    'order_id' => $order->id,
                    'title' => "Pesanan #{$order->id} Berhasil Dibuat",
                    'message' => match (true) {
                        $isCashPayment => 'Pesanan Anda dengan metode Tunai di Toko (Rp '.number_format($totalAmount, 0, ',', '.').') telah diterima dan masuk antrean outlet.',
                        $paymentMethod === 'bri_va' => 'Pesanan Anda (Rp '.number_format($totalAmount, 0, ',', '.').') berhasil dibuat. Selesaikan pembayaran BRI Virtual Account agar pesanan segera diproses.',
                        default => 'Pesanan Anda (Rp '.number_format($totalAmount, 0, ',', '.').') berhasil dibuat. Selesaikan pembayaran QRIS agar pesanan segera diproses.',
                    },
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

        if ($order->payment_method === 'qris' && $order->payment_status === Order::PAYMENT_STATUS_PENDING) {
            if ($order->qris_url === null) {
                try {
                    $qrisCharge = $midtrans->createQrisCharge($order);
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
                        'message' => 'Layanan pembayaran QRIS sedang tidak tersedia. Stok telah dilepas; silakan coba lagi.',
                    ], 502);
                }

                $order = DB::transaction(function () use ($order, $qrisCharge): Order {
                    $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

                    if (
                        $lockedOrder->order_status !== Order::STATUS_CANCELLED
                        && $lockedOrder->payment_status === Order::PAYMENT_STATUS_PENDING
                        && $lockedOrder->qris_url === null
                    ) {
                        $lockedOrder->midtrans_order_id = $qrisCharge['order_id'] ?? $lockedOrder->midtrans_order_id ?? ('DUNDA-'.$lockedOrder->id);
                        $lockedOrder->midtrans_transaction_id = $qrisCharge['transaction_id'] ?? $lockedOrder->midtrans_transaction_id;
                        $lockedOrder->qris_url = $qrisCharge['qr_url'];
                        $lockedOrder->qr_string = $qrisCharge['qr_string'] ?? null;

                        if (is_string($qrisCharge['expiry_time'] ?? null) && $qrisCharge['expiry_time'] !== '') {
                            try {
                                $lockedOrder->payment_expires_at = CarbonImmutable::parse($qrisCharge['expiry_time'], 'Asia/Jakarta')->utc();
                            } catch (Throwable) {
                                // Keep default 15-minute expiry when Midtrans expiry_time cannot be parsed.
                            }
                        }

                        $lockedOrder->save();
                    }

                    return $lockedOrder;
                }, attempts: 3);
            }

            if ($order->qris_url !== null) {
                $this->clearOrderedCartItems($customerId, $order);
                $qrisPageUrl = route('customer.orders.qris', $order);

                if (! $request->expectsJson()) {
                    return redirect()->to($qrisPageUrl);
                }

                return response()->json([
                    'order_id' => $order->id,
                    'order_status' => $order->order_status,
                    'payment_status' => $order->payment_status,
                    'total_amount' => $order->total_amount,
                    'pickup_date' => $order->pickup_date->toDateString(),
                    'redirect_url' => $qrisPageUrl,
                    'qris_url' => $order->qris_url,
                ], $isExistingOrder ? 200 : 201);
            }
        }

        if ($order->payment_method === 'bri_va' && $order->payment_status === Order::PAYMENT_STATUS_PENDING) {
            if ($order->va_number === null) {
                try {
                    $vaCharge = $midtrans->createBriVaCharge($order);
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
                        'message' => 'Layanan pembayaran BRI Virtual Account sedang tidak tersedia. Stok telah dilepas; silakan coba lagi.',
                    ], 502);
                }

                $order = DB::transaction(function () use ($order, $vaCharge): Order {
                    $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

                    if (
                        $lockedOrder->order_status !== Order::STATUS_CANCELLED
                        && $lockedOrder->payment_status === Order::PAYMENT_STATUS_PENDING
                        && $lockedOrder->va_number === null
                    ) {
                        $lockedOrder->midtrans_order_id = $vaCharge['order_id'] ?? $lockedOrder->midtrans_order_id ?? ('DUNDA-'.$lockedOrder->id);
                        $lockedOrder->midtrans_transaction_id = $vaCharge['transaction_id'] ?? $lockedOrder->midtrans_transaction_id;
                        $lockedOrder->va_number = $vaCharge['va_number'];
                        $lockedOrder->va_bank = $vaCharge['bank'] ?? 'bri';

                        if (is_string($vaCharge['expiry_time'] ?? null) && $vaCharge['expiry_time'] !== '') {
                            try {
                                $lockedOrder->payment_expires_at = CarbonImmutable::parse($vaCharge['expiry_time'], 'Asia/Jakarta')->utc();
                            } catch (Throwable) {
                                // Keep default 15-minute expiry when Midtrans expiry_time cannot be parsed.
                            }
                        }

                        $lockedOrder->save();
                    }

                    return $lockedOrder;
                }, attempts: 3);
            }

            if ($order->va_number !== null) {
                $this->clearOrderedCartItems($customerId, $order);
                $vaPageUrl = route('customer.orders.va', $order);

                if (! $request->expectsJson()) {
                    return redirect()->to($vaPageUrl);
                }

                return response()->json([
                    'order_id' => $order->id,
                    'order_status' => $order->order_status,
                    'payment_status' => $order->payment_status,
                    'total_amount' => $order->total_amount,
                    'pickup_date' => $order->pickup_date->toDateString(),
                    'redirect_url' => $vaPageUrl,
                    'va_number' => $order->va_number,
                    'va_bank' => $order->va_bank ?? 'bri',
                ], $isExistingOrder ? 200 : 201);
            }
        }

        $this->clearOrderedCartItems($customerId, $order);

        return response()->json([
            'order_id' => $order->id,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
            'total_amount' => $order->total_amount,
            'pickup_date' => $order->pickup_date->toDateString(),
        ], $isExistingOrder ? 200 : 201);
    }

    private function clearOrderedCartItems(int $userId, Order $order): void
    {
        $productIds = $order->items()->pluck('product_id')->filter()->all();

        if ($productIds !== []) {
            Cart::query()
                ->where('user_id', $userId)
                ->whereIn('product_id', $productIds)
                ->delete();
        }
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
