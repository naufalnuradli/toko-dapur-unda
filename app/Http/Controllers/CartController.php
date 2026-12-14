<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request, CartService $cartService): View
    {
        return view('customer.cart.index', [
            'products' => Product::all(),
            'cartItems' => $cartService->getItems($request->user()),
        ]);
    }

    /**
     * Validate and persist a product added to the authenticated customer's cart.
     */
    public function store(Request $request, CartService $cartService): JsonResponse|RedirectResponse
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

        $result = $cartService->addItem($user, $product, (int) $validated['quantity']);

        if (! $result['success']) {
            return $request->expectsJson()
                ? response()->json([
                    'message' => $result['message'],
                    'items' => $result['items'],
                    'cart_count' => count($result['items']),
                ], 422)
                : redirect()->back()->with('error', $result['message']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'allowed' => true,
                'success' => true,
                'message' => $result['message'],
                'items' => $result['items'],
                'cart_count' => count($result['items']),
                'product' => [
                    'id' => $product->id,
                    'slug' => $product->slug,
                    'name' => $product->name,
                    'stock_quantity' => $product->stock,
                ],
            ]);
        }

        return redirect()->back()->with('status', $result['message']);
    }

    public function update(Request $request, CartService $cartService): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
        ], [
            'quantity.min' => 'Jumlah minimal 1. Gunakan tombol Hapus untuk mengeluarkan produk.',
        ]);

        $product = Product::query()->where('slug', $validated['slug'])->first();

        if ($product === null) {
            $message = 'Produk tidak ditemukan atau sudah tidak tersedia.';

            return $request->expectsJson()
                ? response()->json([
                    'message' => $message,
                    'items' => $cartService->getItems($user),
                ], 422)
                : redirect()->back()->with('error', $message);
        }

        $result = $cartService->updateQuantity($user, $product, (int) $validated['quantity']);

        if (! $result['success']) {
            return $request->expectsJson()
                ? response()->json([
                    'message' => $result['message'],
                    'items' => $result['items'],
                    'cart_count' => count($result['items']),
                ], 422)
                : redirect()->back()->with('error', $result['message']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'capped' => $result['capped'] ?? false,
                'message' => $result['message'],
                'items' => $result['items'],
                'cart_count' => count($result['items']),
            ]);
        }

        return redirect()->back()->with('status', $result['message']);
    }

    public function destroy(Request $request, CartService $cartService): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:255'],
        ]);

        $product = Product::query()->where('slug', $validated['slug'])->first();
        $result = $cartService->removeItem($user, $product, $validated['slug']);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'items' => $result['items'],
                'cart_count' => count($result['items']),
            ]);
        }

        return redirect()->back()->with('status', $result['message']);
    }
}
