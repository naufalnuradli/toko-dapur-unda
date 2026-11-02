<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Dapur Unda, beranda">
            <span class="brand-name">Dapur Unda</span>
            <span class="brand-tagline">Artisanal Bakery</span>
        </a>

        <nav class="primary-nav" aria-label="Navigasi utama">
            <a @class(['nav-link', 'is-active' => request()->routeIs('home')]) href="{{ route('home') }}">Beranda</a>
            <a class="nav-link" href="{{ route('home') }}#katalog">Katalog</a>
            <a class="nav-link" href="{{ route('home') }}#pesanan">Pesanan Saya</a>
            <a class="nav-link" href="{{ route('home') }}#notifikasi">Notifikasi</a>
        </nav>

        <div class="header-actions">
            <label class="search-field header-search">
                <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                <input type="search" placeholder="Cari roti &amp; pastry..." aria-label="Cari roti dan pastry" data-product-search>
            </label>

            <a class="cart-button" href="{{ route('cart.index') }}" aria-label="Keranjang, 0 item" data-cart-link>
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                <span class="cart-count" data-cart-count>0</span>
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
        </div>
    </div>
</header>
