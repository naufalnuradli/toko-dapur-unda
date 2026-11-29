<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Dapur Unda, beranda">
            <span class="brand-name">Dapur Unda</span>
            <span class="brand-tagline">Artisanal Bakery</span>
        </a>

        <nav class="primary-nav" aria-label="Navigasi utama">
            <a @class(['nav-link', 'is-active' => request()->routeIs('home')]) @if (request()->routeIs('home')) aria-current="page" @endif href="{{ route('home') }}">Beranda</a>
            <a class="nav-link" href="{{ route('home') }}#katalog">Katalog</a>
            <a @class(['nav-link', 'is-active' => request()->routeIs('orders.*')]) @if (request()->routeIs('orders.*')) aria-current="page" @endif href="{{ route('orders.index') }}">Pesanan</a>
        </nav>

        <div class="header-actions">
            <a class="cart-button" href="{{ route('cart.index') }}" aria-label="Keranjang, 0 item" data-cart-link>
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                <span class="cart-count" data-cart-count hidden>0</span>
            </a>
            <a class="notification-button desktop-notification-link" href="{{ route('home') }}#notifikasi" aria-label="Notifikasi" title="Notifikasi">
                <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"></path></svg>
            </a>

            @guest
                <div class="header-auth-links">
                    <a class="header-auth-link" href="{{ route('login') }}">Masuk</a>
                    <a class="header-auth-link header-auth-link-primary" href="{{ route('register') }}">Daftar</a>
                </div>
            @else
                <div class="profile-chip">
                    <span class="profile-avatar" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3"></circle><path d="M5.5 20a6.5 6.5 0 0 1 13 0"></path></svg>
                    </span>
                    <span class="profile-copy">
                        <span class="profile-name">{{ auth()->user()->name }}</span>
                        <span class="profile-role">Pelanggan</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="header-logout-button" type="submit">Keluar</button>
                    </form>
                </div>
            @endguest

            <details class="mobile-profile-menu">
                <summary aria-label="Menu profil" title="Menu profil">
                    <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                        <circle cx="12" cy="8" r="3"></circle>
                        <path d="M5.5 20a6.5 6.5 0 0 1 13 0"></path>
                    </svg>
                </summary>
                <div class="mobile-profile-panel">
                    @guest
                        <a href="{{ route('login') }}">Masuk</a>
                        <a href="{{ route('register') }}">Daftar</a>
                    @else
                        <span class="mobile-profile-name">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit">Keluar</button>
                        </form>
                    @endguest
                </div>
            </details>
        </div>
    </div>
</header>

<nav class="mobile-bottom-nav" aria-label="Navigasi utama">
    <a @class(['mobile-nav-link', 'is-active' => request()->routeIs('home')]) @if (request()->routeIs('home')) aria-current="page" @endif href="{{ route('home') }}">
        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1Z"></path></svg>
        <span>Beranda</span>
    </a>
    <a class="mobile-nav-link" href="{{ route('home') }}#katalog">
        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><rect x="3" y="4" width="8" height="7" rx="1"></rect><rect x="13" y="4" width="8" height="7" rx="1"></rect><rect x="3" y="13" width="8" height="7" rx="1"></rect><rect x="13" y="13" width="8" height="7" rx="1"></rect></svg>
        <span>Katalog</span>
    </a>
    <a @class(['mobile-nav-link', 'is-active' => request()->routeIs('orders.*')]) @if (request()->routeIs('orders.*')) aria-current="page" @endif href="{{ route('orders.index') }}">
        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M4 5h16v15H4zM8 3v4m8-4v4M4 10h16"></path><path d="m9 15 2 2 4-4"></path></svg>
        <span>Pesanan</span>
    </a>
    <a class="mobile-nav-link" href="{{ route('home') }}#notifikasi">
        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"></path></svg>
        <span>Notifikasi</span>
    </a>
</nav>
