<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Validate whether an authenticated customer can add a product to the cart.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $activeOrder = Order::activeForUser($user->id);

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

        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $product = Product::query()->where('slug', $validated['slug'])->first();

        if ($product === null) {
            $message = 'Produk tidak ditemukan atau sudah tidak tersedia.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : redirect()->back()->with('error', $message);
        }

        if ($product->stock < 1) {
            $message = 'Produk sedang habis dan tidak dapat ditambahkan.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : redirect()->back()->with('error', $message);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'allowed' => true,
                'product' => [
                    'slug' => $product->slug,
                    'name' => $product->name,
                    'stock_quantity' => $product->stock,
                ],
            ]);
        }

        return redirect()->back()->with('status', "{$product->name} siap ditambahkan ke keranjang.");
    }
}
