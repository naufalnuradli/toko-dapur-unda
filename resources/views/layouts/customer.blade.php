<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#fff8f6">
    <title>@yield('title', 'Dapur Unda — Artisanal Bakery')</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/dapurunda.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;1,600&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/customer-home.css') }}">
    @stack('styles')
    @php
        $initialCartItems = auth()->check() && auth()->user()->role === 'customer'
            ? app(\App\Services\CartService::class)->getItems(auth()->user())
            : [];
    @endphp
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
        window.customerAuthState = {{ Illuminate\Support\Js::from([
            'isAuthenticated' => auth()->check(),
            'loginUrl' => route('login'),
            'cartAddUrl' => route('cart.add'),
            'cartUpdateUrl' => route('cart.update'),
            'cartRemoveUrl' => route('cart.destroy'),
            'ordersUrl' => route('orders.index'),
            'csrfToken' => csrf_token(),
        ]) }};
        window.customerInitialCart = {{ Illuminate\Support\Js::from($initialCartItems) }};
        window.duActiveOrderModalFlash = {{ Illuminate\Support\Js::from(session('active_order_modal')) }};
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

    <div
        id="guest-login-modal"
        class="du-guest-modal-backdrop"
        data-guest-login-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="guest-login-modal-title"
        hidden
    >
        <div class="du-guest-modal-dialog">
            <div class="du-guest-modal-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                    <polyline points="10 17 15 12 10 7"></polyline>
                    <line x1="15" y1="12" x2="3" y2="12"></line>
                </svg>
            </div>
            <h2 id="guest-login-modal-title" class="du-guest-modal-title">Silakan Masuk Terlebih Dahulu</h2>
            <p class="du-guest-modal-desc">Masuk ke akun Anda untuk menambahkan produk ke keranjang dan mulai memesan.</p>
            <div class="du-guest-modal-actions">
                <a href="{{ route('login') }}" class="du-guest-modal-btn-primary">Masuk / Login</a>
                <button type="button" class="du-guest-modal-btn-secondary" data-guest-modal-close>Kembali</button>
            </div>
        </div>
    </div>

    <div
        id="duActiveOrderModal"
        class="du-guest-modal-backdrop"
        data-active-order-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="du-active-order-modal-title"
        hidden
    >
        <div class="du-guest-modal-dialog">
            <div class="du-guest-modal-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
            </div>
            <h2 id="du-active-order-modal-title" class="du-guest-modal-title">Pesanan Sebelumnya Masih Aktif</h2>
            <p class="du-guest-modal-desc">
                Anda masih memiliki pesanan aktif
                <span id="duActiveOrderCode" class="du-active-order-badge"></span>
                yang sedang berjalan. Selesaikan pesanan ini terlebih dahulu sebelum memesan kembali.
            </p>
            <div class="du-guest-modal-actions">
                <a id="duActiveOrderLink" href="{{ route('orders.index') }}" class="du-guest-modal-btn-primary">Lihat Pesanan</a>
                <button type="button" class="du-guest-modal-btn-secondary" data-active-order-modal-close>Kembali</button>
            </div>
        </div>
    </div>

    @auth
        <div
            id="duLogoutConfirmModal"
            class="du-guest-modal-backdrop"
            data-logout-confirm-modal
            role="dialog"
            aria-modal="true"
            aria-labelledby="du-logout-confirm-modal-title"
            hidden
        >
            <div class="du-guest-modal-dialog">
                <div class="du-guest-modal-icon du-logout-modal-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                </div>
                <h2 id="du-logout-confirm-modal-title" class="du-guest-modal-title">Konfirmasi Keluar</h2>
                <p class="du-guest-modal-desc">Apakah Anda yakin ingin keluar dari akun Anda?</p>
                <div class="du-guest-modal-actions">
                    <button type="button" class="du-guest-modal-btn-secondary" data-logout-modal-close>Batal</button>
                    <form id="customer-logout-form" action="{{ route('logout') }}" method="POST" class="du-logout-modal-form">
                        @csrf
                        <button type="submit" class="du-guest-modal-btn-danger">Ya, Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    @endauth

    @stack('scripts')
</body>
</html>
