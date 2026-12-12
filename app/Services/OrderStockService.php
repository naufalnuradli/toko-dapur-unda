<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

class OrderStockService
{
    public function restoreReservedStock(Order $order): void
    {
        if ($order->order_status === Order::STATUS_CANCELLED) {
            return;
        }

        $orderItems = $order->items()
            ->orderBy('id')
            ->get();

        if ($orderItems->contains(fn ($item): bool => $item->product_id === null)) {
            throw ValidationException::withMessages([
                'order_status' => 'Stok pesanan lama tidak dapat dikembalikan otomatis. Hubungi pengelola database sebelum membatalkan pesanan ini.',
            ]);
        }

        $productIds = $orderItems
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $products = Product::withTrashed()
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($orderItems as $orderItem) {
            $product = $products->get($orderItem->product_id);
            if ($product === null) {
                throw ValidationException::withMessages([
                    'order_status' => 'Produk terkait pesanan tidak ditemukan; pembatalan dihentikan agar stok tidak salah.',
                ]);
            }

            if ($product->stock > 4294967295 - $orderItem->quantity) {
                throw ValidationException::withMessages([
                    'order_status' => "Pengembalian stok {$product->name} melebihi batas maksimum.",
                ]);
            }

            $product->stock += $orderItem->quantity;
            $product->save();
        }
    }
}
