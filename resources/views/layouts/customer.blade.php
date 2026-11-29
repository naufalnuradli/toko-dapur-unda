<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fff8f6">
    <title>@yield('title', 'Dapur Unda — Artisanal Bakery')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;1,600&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/customer-home.css') }}">
    @stack('styles')
    <script>
        window.customerProductCatalog = {{ Illuminate\Support\Js::from($products->map(fn ($product) => [
            'slug' => $product->slug,
            'name' => $product->name,
            'category' => $product->category,
            'price' => number_format($product->price, 0, ',', '.'),
            'price_amount' => (int) $product->price,
            'stock_quantity' => $product->stock,
            'image' => $product->image
                ? (str_starts_with($product->image, 'products/')
                    ? asset('storage/'.$product->image)
                    : asset('images/homepage/'.$product->image))
                : asset('images/homepage/hero-rack.png'),
        ])->values()) }};
    </script>
    <script src="{{ asset('js/customer-cart.js') }}" defer></script>
    <script src="{{ asset('js/customer-home.js') }}" defer></script>
</head>
<body>
    @yield('content')
    <div
        class="cart-toast"
        data-cart-toast
        role="status"
        aria-live="polite"
        aria-atomic="true"
        hidden
    ></div>
    @stack('scripts')
</body>
</html>
