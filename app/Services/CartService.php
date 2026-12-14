<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CartService
{
    public function hasPersistedUser(?User $user): bool
    {
        return $user !== null && $user->getKey() !== null;
    }

    /**
     * @return list<array{product_id: int, slug: string, quantity: int}>
     */
    public function getItems(?User $user): array
    {
        if (! $this->hasPersistedUser($user)) {
            return [];
        }

        $rows = Cart::query()
            ->with('product')
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->get();

        $items = [];

        foreach ($rows as $row) {
            $product = $row->product;
            if ($product === null) {
                $row->delete();

                continue;
            }

            if ($product->stock < 1) {
                continue;
            }

            $quantity = min((int) $row->quantity, (int) $product->stock);
            if ($quantity < 1) {
                $row->delete();

                continue;
            }

            if ($quantity !== (int) $row->quantity) {
                $row->quantity = $quantity;
                $row->save();
            }

            $items[] = [
                'product_id' => (int) $product->id,
                'slug' => (string) $product->slug,
                'quantity' => $quantity,
            ];
        }

        return $items;
    }

    public function getItemCount(?User $user): int
    {
        return count($this->getItems($user));
    }

    /**
     * @return array{
     *     success: bool,
     *     capped?: bool,
     *     quantity_added?: int,
     *     quantity?: int,
     *     message: string,
     *     items: list<array{product_id: int, slug: string, quantity: int}>
     * }
     */
    public function addItem(?User $user, Product $product, int $requestedQuantity): array
    {
        if (! $this->hasPersistedUser($user)) {
            return [
                'success' => false,
                'message' => 'Silakan masuk terlebih dahulu.',
                'items' => [],
            ];
        }

        if ($requestedQuantity < 1) {
            return [
                'success' => false,
                'message' => 'Produk atau jumlah yang dipilih tidak valid.',
                'items' => $this->getItems($user),
            ];
        }

        if ($product->stock < 1) {
            return [
                'success' => false,
                'message' => 'Produk sedang habis dan tidak dapat ditambahkan.',
                'items' => $this->getItems($user),
            ];
        }

        $outcome = DB::transaction(function () use ($user, $product, $requestedQuantity): array {
            $existing = Cart::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            $currentQuantity = $existing !== null ? (int) $existing->quantity : 0;
            $quantityToAdd = min($requestedQuantity, max(0, (int) $product->stock - $currentQuantity));

            if ($quantityToAdd < 1) {
                return [
                    'success' => false,
                    'message' => "Stok {$product->name} sudah mencapai batas yang tersedia ({$product->stock} pcs).",
                ];
            }

            $newQuantity = $currentQuantity + $quantityToAdd;

            if ($existing !== null) {
                $existing->quantity = $newQuantity;
                $existing->save();
            } else {
                Cart::query()->create([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                    'quantity' => $newQuantity,
                ]);
            }

            return [
                'success' => true,
                'capped' => $quantityToAdd < $requestedQuantity,
                'quantity_added' => $quantityToAdd,
                'quantity' => $newQuantity,
            ];
        }, attempts: 3);

        if (! $outcome['success']) {
            return [
                'success' => false,
                'message' => $outcome['message'],
                'items' => $this->getItems($user),
            ];
        }

        return [
            'success' => true,
            'capped' => $outcome['capped'],
            'quantity_added' => $outcome['quantity_added'],
            'quantity' => $outcome['quantity'],
            'message' => $outcome['capped']
                ? "{$product->name} ditambahkan sebanyak {$outcome['quantity_added']} pcs. Jumlah disesuaikan dengan stok yang tersedia."
                : "{$product->name} berhasil ditambahkan ke keranjang (jumlah: {$outcome['quantity_added']}).",
            'items' => $this->getItems($user),
        ];
    }

    /**
     * @return array{
     *     success: bool,
     *     capped?: bool,
     *     quantity?: int,
     *     message: string,
     *     items: list<array{product_id: int, slug: string, quantity: int}>
     * }
     */
    public function updateQuantity(?User $user, Product $product, int $requestedQuantity): array
    {
        if (! $this->hasPersistedUser($user)) {
            return [
                'success' => false,
                'message' => 'Silakan masuk terlebih dahulu.',
                'items' => [],
            ];
        }

        if ($requestedQuantity < 1) {
            return [
                'success' => false,
                'message' => 'Jumlah minimal 1. Gunakan tombol Hapus untuk mengeluarkan produk.',
                'items' => $this->getItems($user),
            ];
        }

        if ($product->stock < 1) {
            $this->removeItem($user, $product, $product->slug);

            return [
                'success' => false,
                'message' => 'Produk sedang habis dan telah dihapus dari keranjang.',
                'items' => $this->getItems($user),
            ];
        }

        $quantity = min($requestedQuantity, (int) $product->stock);
        $capped = $requestedQuantity > (int) $product->stock;

        $existing = Cart::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing === null) {
            return [
                'success' => false,
                'message' => 'Produk tidak ditemukan di keranjang.',
                'items' => $this->getItems($user),
            ];
        }

        $existing->quantity = $quantity;
        $existing->save();

        return [
            'success' => true,
            'capped' => $capped,
            'quantity' => $quantity,
            'message' => $capped
                ? "Jumlah {$product->name} dibatasi sesuai stok, yaitu {$product->stock} pcs."
                : "Jumlah {$product->name} diperbarui menjadi {$quantity}.",
            'items' => $this->getItems($user),
        ];
    }

    /**
     * @return array{
     *     success: bool,
     *     message: string,
     *     items: list<array{product_id: int, slug: string, quantity: int}>
     * }
     */
    public function removeItem(?User $user, ?Product $product, ?string $slug = null): array
    {
        if (! $this->hasPersistedUser($user)) {
            return [
                'success' => false,
                'message' => 'Silakan masuk terlebih dahulu.',
                'items' => [],
            ];
        }

        if ($product !== null) {
            Cart::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->delete();
        }

        return [
            'success' => true,
            'message' => ($product?->name ?? 'Produk').' dihapus dari keranjang.',
            'items' => $this->getItems($user),
        ];
    }

    /**
     * @param  list<int>|null  $productIds
     */
    public function clearCart(?User $user, ?array $productIds = null): void
    {
        if (! $this->hasPersistedUser($user)) {
            return;
        }

        $query = Cart::query()->where('user_id', $user->id);
        if ($productIds !== null) {
            $query->whereIn('product_id', $productIds);
        }
        $query->delete();
    }
}
