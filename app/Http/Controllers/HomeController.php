<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    /**
     * Display the home page with products, active order, and customer reviews.
     */
    public function index(Request $request): View
    {
        $products = Product::all();
        $featuredCategories = $products
            ->filter(fn (Product $product): bool => filled($product->category))
            ->groupBy('category')
            ->map(function ($categoryProducts, $categoryName): array {
                $categoryName = (string) $categoryName;
                $categoryProduct = $categoryProducts->first();
                $imageUrl = $categoryProduct->image
                    ? (str_starts_with($categoryProduct->image, 'products/')
                        ? asset('storage/'.$categoryProduct->image)
                        : asset('images/homepage/'.$categoryProduct->image))
                    : asset('images/homepage/hero-rack.png');

                return [
                    'name' => $categoryName,
                    'slug' => Str::slug($categoryName),
                    'product_count' => $categoryProducts->count(),
                    'image_url' => $imageUrl,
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
}
