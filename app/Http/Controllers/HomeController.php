<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    /**
     * Display the home page with products, active order, and customer reviews.
     */
    public function index(Request $request): View
    {
        $products = Product::all();

        $salesByProductId = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotNull('order_items.product_id')
            ->where('orders.order_status', '!=', Order::STATUS_CANCELLED)
            ->select('order_items.product_id', DB::raw('SUM(order_items.quantity) as total_sold'))
            ->groupBy('order_items.product_id')
            ->pluck('total_sold', 'order_items.product_id');

        $featuredCategories = $products
            ->filter(fn (Product $product): bool => filled($product->category))
            ->groupBy('category')
            ->take(4)
            ->map(function (Collection $categoryProducts, $categoryName) use ($salesByProductId): array {
                $categoryName = (string) $categoryName;
                $thumbnailProduct = $this->resolveCategoryThumbnailProduct($categoryProducts, $salesByProductId);

                return [
                    'name' => $categoryName,
                    'slug' => Str::slug($categoryName),
                    'product_count' => $categoryProducts->count(),
                    'image_url' => $this->resolveProductImageUrl($thumbnailProduct?->image),
                ];
            })
            ->values();

        $customer = $request->user();
        $activeOrder = $customer === null
            ? null
            : Order::query()
                ->where('user_id', $customer->id)
                ->where('order_status', Order::STATUS_AWAITING_PAYMENT)
                ->where('payment_status', Order::PAYMENT_STATUS_PENDING)
                ->whereNotNull('xendit_invoice_url')
                ->where('payment_expires_at', '>', now())
                ->latest()
                ->first();

        $testimonials = Review::query()
            ->with(['user:id,name,avatar', 'order.items'])
            ->forCompletedOrders()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        $activeCustomerOrder = ($customer !== null && $customer->role !== 'admin')
            ? Order::activeForUser($customer->id)
            : null;

        return view('customer.home', [
            'products' => $products,
            'featuredCategories' => $featuredCategories,
            'activeOrder' => $activeOrder,
            'activeCustomerOrder' => $activeCustomerOrder,
            'testimonials' => $testimonials,
        ]);
    }

    /**
     * Handle single action invocation if routed directly to controller.
     */
    public function __invoke(Request $request): View
    {
        return $this->index($request);
    }

    /**
     * Select the best-selling product with a non-empty image in a category,
     * falling back to the first product with an image if none have sales.
     *
     * @param  Collection<int, Product>  $categoryProducts
     * @param  Collection<int|string, int|string>  $salesByProductId
     */
    private function resolveCategoryThumbnailProduct(Collection $categoryProducts, Collection $salesByProductId): ?Product
    {
        return $categoryProducts
            ->filter(fn (Product $product): bool => filled($product->image))
            ->sort(function (Product $a, Product $b) use ($salesByProductId): int {
                $salesA = (int) $salesByProductId->get($a->id, 0);
                $salesB = (int) $salesByProductId->get($b->id, 0);

                if ($salesA !== $salesB) {
                    return $salesB <=> $salesA;
                }

                return $a->id <=> $b->id;
            })
            ->first();
    }

    /**
     * Resolve a product image path to its public URL, or the default placeholder.
     */
    private function resolveProductImageUrl(?string $image): string
    {
        if (! filled($image)) {
            return asset('images/homepage/hero-rack.png');
        }

        if (str_starts_with($image, 'products/')) {
            return asset('storage/'.$image);
        }

        return asset('images/homepage/'.$image);
    }
}
