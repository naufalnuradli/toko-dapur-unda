@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/customer-notifications.css') }}">
    @endpush
    @push('scripts')
        <script src="{{ asset('js/customer-notifications.js') }}" defer></script>
    @endpush
@endonce

@php
    $isAdminPreview = auth()->check() && auth()->user()->role === 'admin';
    $headerUnreadCount = 0;
    $headerNotifications = collect();

    if (auth()->check()) {
        $headerUnreadCount = \App\Models\Notification::query()
            ->where('user_id', auth()->id())
            ->unread()
            ->count();

        $headerNotifications = \App\Models\Notification::query()
            ->where('user_id', auth()->id())
            ->latest()
            ->take(6)
            ->get();
    }
@endphp

<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Dapur Unda, beranda">
            <span class="brand-name">Dapur Unda</span>
            <span class="brand-tagline">Artisanal Bakery</span>
        </a>

        <nav class="primary-nav" aria-label="Navigasi utama">
            <a @class(['nav-link', 'is-active' => request()->routeIs('home')]) @if (request()->routeIs('home'))
            aria-current="page" @endif data-nav-section="beranda" href="{{ route('home') }}">Beranda</a>
            <a class="nav-link" data-nav-section="katalog" href="{{ route('home') }}#katalog">Katalog</a>
            <a class="nav-link" data-nav-section="cara-pesan" href="{{ route('home') }}#cara-pesan">Cara Pesan</a>
            <a class="nav-link" data-nav-section="faq" href="{{ route('home') }}#faq">FAQ</a>
            <a @class(['nav-link', 'is-active' => request()->routeIs('orders.*')]) @if (request()->routeIs('orders.*'))
            aria-current="page" @endif href="{{ route('orders.index') }}">Pesanan</a>
        </nav>

        <div class="header-actions">
            @if ($isAdminPreview)
                <a class="header-auth-link header-auth-link-primary" href="{{ route('admin.dashboard') }}">Kembali ke Admin</a>
            @else
                <a class="cart-button" href="{{ route('cart.index') }}" aria-label="Keranjang, 0 item" data-cart-link>
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L22 8H6"></path>
                        <circle cx="10" cy="20" r="1"></circle>
                        <circle cx="18" cy="20" r="1"></circle>
                    </svg>
                    <span class="cart-count" data-cart-count hidden>0</span>
                </a>
            @endif

            @auth
                <div class="du-notif-wrap" data-du-notif-wrapper>
                    <button type="button" class="notification-button du-notif-bell-btn"
                        aria-label="Notifikasi{{ $headerUnreadCount > 0 ? ', ' . $headerUnreadCount . ' belum dibaca' : '' }}"
                        aria-expanded="false" aria-controls="du-notif-dropdown" title="Notifikasi" data-du-notif-toggle>
                        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                            <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"></path>
                        </svg>
                        @if ($headerUnreadCount > 0)
                            <span class="du-notif-badge"
                                data-du-notif-badge>{{ $headerUnreadCount > 99 ? '99+' : $headerUnreadCount }}</span>
                        @endif
                    </button>

                    <div id="du-notif-dropdown" class="du-notif-dropdown" data-du-notif-dropdown hidden>
                        <div class="du-notif-dropdown-header">
                            <p class="du-notif-dropdown-title">Notifikasi</p>
                            @if ($headerUnreadCount > 0)
                                <form method="POST" action="{{ route('notifications.read-all') }}"
                                    class="du-notif-mark-all-form" data-du-notif-mark-all-form>
                                    @csrf
                                    <button type="submit" class="du-notif-mark-all-btn" data-du-notif-mark-all-btn>Tandai semua
                                        sudah dibaca</button>
                                </form>
                            @endif
                        </div>

                        <div class="du-notif-dropdown-list">
                            @forelse ($headerNotifications as $notification)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}"
                                    class="du-notif-dropdown-form">
                                    @csrf
                                    <button type="submit"
                                        class="du-notif-dropdown-item {{ $notification->isUnread() ? 'du-notif-is-unread' : '' }}">
                                        <span class="du-notif-item-dot" aria-hidden="true"></span>
                                        <span class="du-notif-item-body">
                                            <span class="du-notif-item-title">{{ $notification->title }}</span>
                                            <span class="du-notif-item-msg">{{ $notification->message }}</span>
                                            <span
                                                class="du-notif-item-time">{{ $notification->created_at->timezone('Asia/Jakarta')->diffForHumans() }}</span>
                                        </span>
                                    </button>
                                </form>
                            @empty
                                <div class="du-notif-dropdown-empty">
                                    Belum ada notifikasi pesanan saat ini.
                                </div>
                            @endforelse
                        </div>

                        <div class="du-notif-dropdown-footer">
                            <a href="{{ route('notifications.index') }}">Lihat Semua Notifikasi</a>
                        </div>
                    </div>
                </div>
            @else
                <a class="notification-button desktop-notification-link" href="{{ route('notifications.index') }}"
                    aria-label="Notifikasi" title="Notifikasi">
                    <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                        <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"></path>
                    </svg>
                </a>
            @endauth

            @guest
                <div class="header-auth-links">
                    <a class="header-auth-link" href="{{ route('login') }}">Masuk</a>
                    <a class="header-auth-link header-auth-link-primary" href="{{ route('register') }}">Daftar</a>
                </div>
            @else
                <div class="profile-chip">
                    <a
                        @class(['profile-chip-link', 'is-active' => $isAdminPreview ? request()->routeIs('admin.profile.*') : request()->routeIs('customer.profile.*')])
                        href="{{ $isAdminPreview ? route('admin.profile.edit') : route('customer.profile.edit') }}"
                        aria-label="Profil saya"
                        title="Lihat & ubah profil"
                        @if ($isAdminPreview ? request()->routeIs('admin.profile.*') : request()->routeIs('customer.profile.*')) aria-current="page" @endif
                    >
                        <span class="profile-avatar" aria-hidden="true">
                            @if (auth()->user()->avatar_url)
                                <img
                                    src="{{ auth()->user()->avatar_url }}"
                                    alt="Foto profil {{ auth()->user()->name }}"
                                    class="profile-avatar-img"
                                >
                            @else
                                <svg viewBox="0 0 24 24">
                                    <circle cx="12" cy="8" r="3"></circle>
                                    <path d="M5.5 20a6.5 6.5 0 0 1 13 0"></path>
                                </svg>
                            @endif
                        </span>
                        <span class="profile-copy">
                            <span class="profile-name">{{ auth()->user()->name }}</span>
                            <span class="profile-role">{{ $isAdminPreview ? 'Admin' : 'Pelanggan' }}</span>
                        </span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="header-logout-button" type="submit">Keluar</button>
                    </form>
                </div>
            @endguest

            <details class="mobile-profile-menu">
                <summary aria-label="Menu profil" title="Menu profil">
                    @if (auth()->check() && auth()->user()->avatar_url)
                        <img
                            src="{{ auth()->user()->avatar_url }}"
                            alt="Foto profil {{ auth()->user()->name }}"
                            class="mobile-profile-avatar-img"
                        >
                    @else
                        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                            <circle cx="12" cy="8" r="3"></circle>
                            <path d="M5.5 20a6.5 6.5 0 0 1 13 0"></path>
                        </svg>
                    @endif
                </summary>
                <div class="mobile-profile-panel">
                    @guest
                        <a href="{{ route('login') }}">Masuk</a>
                        <a href="{{ route('register') }}">Daftar</a>
                    @else
                        <span class="mobile-profile-name">{{ auth()->user()->name }}</span>
                        @if ($isAdminPreview)
                            <a href="{{ route('admin.dashboard') }}">Kembali ke Admin</a>
                            <a href="{{ route('admin.profile.edit') }}">Profil Saya</a>
                        @else
                            <a href="{{ route('customer.profile.edit') }}">Profil Saya</a>
                        @endif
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
    <a @class(['mobile-nav-link', 'is-active' => request()->routeIs('home')]) @if (request()->routeIs('home'))
    aria-current="page" @endif data-nav-section="beranda" href="{{ route('home') }}">
        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
            <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v7h-4v7H4a1 1 0 0 1-1-1Z"></path>
        </svg>
        <span>Beranda</span>
    </a>
    <a class="mobile-nav-link" data-nav-section="katalog" href="{{ route('home') }}#katalog">
        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
            <rect x="3" y="4" width="8" height="7" rx="1"></rect>
            <rect x="13" y="4" width="8" height="7" rx="1"></rect>
            <rect x="3" y="13" width="8" height="7" rx="1"></rect>
            <rect x="13" y="13" width="8" height="7" rx="1"></rect>
        </svg>
        <span>Katalog</span>
    </a>
    <a @class(['mobile-nav-link', 'is-active' => request()->routeIs('orders.*')]) @if (request()->routeIs('orders.*'))
    aria-current="page" @endif href="{{ route('orders.index') }}">
        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
            <path d="M4 5h16v15H4zM8 3v4m8-4v4M4 10h16"></path>
            <path d="m9 15 2 2 4-4"></path>
        </svg>
        <span>Pesanan</span>
    </a>
    <a @class(['mobile-nav-link', 'du-notif-mobile-link', 'is-active' => request()->routeIs('notifications.*')]) @if (request()->routeIs('notifications.*')) aria-current="page" @endif href="{{ route('notifications.index') }}">
        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
            <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"></path>
        </svg>
        @if ($headerUnreadCount > 0)
            <span class="du-notif-mobile-badge"
                data-du-notif-mobile-badge>{{ $headerUnreadCount > 99 ? '99+' : $headerUnreadCount }}</span>
        @endif
        <span>Notifikasi</span>
    </a>
</nav>