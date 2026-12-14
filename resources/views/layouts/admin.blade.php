<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fff8f6">
    <title>@yield('title', 'Admin — Dapur Unda')</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/dapurunda.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin-products.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-notifications.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @stack('styles')
</head>
<body class="admin-body">
    <div class="admin-sidebar-backdrop" data-admin-sidebar-backdrop aria-hidden="true"></div>
    <aside class="admin-sidebar" id="admin-sidebar">
        <div class="admin-sidebar-header">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                <span class="admin-brand-mark">
                    <img
                        src="{{ asset('images/dapurunda.webp') }}"
                        alt="Dapur Unda Artisanal Bakery"
                        class="admin-brand-logo"
                    >
                </span>
                <span class="admin-brand-copy"><strong>Dapur Unda</strong><small>ADMIN PANEL</small></span>
            </a>
        </div>

        <nav class="admin-navigation" aria-label="Navigasi admin">
            <a
                @class(['admin-navigation-link', 'is-active' => request()->routeIs('admin.dashboard')])
                href="{{ route('admin.dashboard') }}"
                data-tooltip="Dashboard Ringkasan"
                @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif
            >
                <span class="admin-navigation-icon" aria-hidden="true">
                    <svg class="admin-nav-svg" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true" focusable="false">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                        <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                        <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                    </svg>
                </span>
                <span class="admin-navigation-text">Dashboard Ringkasan</span>
            </a>
            <a
                @class(['admin-navigation-link', 'is-active' => request()->routeIs('admin.orders.*')])
                href="{{ route('admin.orders.index') }}"
                data-tooltip="Kelola Pesanan"
                @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif
            >
                <span class="admin-navigation-icon" aria-hidden="true">
                    <svg class="admin-nav-svg" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true" focusable="false">
                        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                        <path d="M3 6h18"></path>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                </span>
                <span class="admin-navigation-text">Kelola Pesanan</span>
            </a>
            <a
                @class(['admin-navigation-link', 'is-active' => request()->routeIs('admin.products.*')])
                href="{{ route('admin.products.index') }}"
                data-tooltip="Kelola Produk &amp; Stok"
                @if (request()->routeIs('admin.products.*')) aria-current="page" @endif
            >
                <span class="admin-navigation-icon" aria-hidden="true">
                    <svg class="admin-nav-svg" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true" focusable="false">
                        <path d="M16.5 9.4 7.55 4.24"></path>
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                        <polyline points="3.29 7 12 12 20.71 7"></polyline>
                        <line x1="12" y1="22" x2="12" y2="12"></line>
                    </svg>
                </span>
                <span class="admin-navigation-text">Kelola Produk &amp; Stok</span>
            </a>
            <a
                @class(['admin-navigation-link', 'is-active' => request()->routeIs('admin.customers.*')])
                href="{{ route('admin.customers.index') }}"
                data-tooltip="Kelola Customer"
                @if (request()->routeIs('admin.customers.*')) aria-current="page" @endif
            >
                <span class="admin-navigation-icon" aria-hidden="true">
                    <svg class="admin-nav-svg" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true" focusable="false">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </span>
                <span class="admin-navigation-text">Kelola Customer</span>
            </a>
            <a
                @class(['admin-navigation-link', 'is-active' => request()->routeIs('admin.reports.*')])
                href="{{ route('admin.reports.index') }}"
                data-tooltip="Laporan Penjualan"
                @if (request()->routeIs('admin.reports.*')) aria-current="page" @endif
            >
                <span class="admin-navigation-icon" aria-hidden="true">
                    <svg class="admin-nav-svg" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true" focusable="false">
                        <line x1="18" y1="20" x2="18" y2="10"></line>
                        <line x1="12" y1="20" x2="12" y2="4"></line>
                        <line x1="6" y1="20" x2="6" y2="14"></line>
                    </svg>
                </span>
                <span class="admin-navigation-text">Laporan Penjualan</span>
            </a>
        </nav>

        <div class="admin-sidebar-account">
            @php
                $currentAdmin = auth()->user();
                $isAdminProfileActive = request()->routeIs('admin.profile.*');
            @endphp
            <a
                href="{{ route('admin.profile.edit') }}"
                @class(['admin-account-card', 'is-active' => $isAdminProfileActive])
                title="Kelola Profil Admin"
                data-tooltip="Profil Admin"
                @if ($isAdminProfileActive) aria-current="page" @endif
            >
                <span class="admin-account-avatar" aria-hidden="true">
                    @if ($currentAdmin?->avatar_url)
                        <img src="{{ $currentAdmin->avatar_url }}" alt="Foto profil {{ $currentAdmin->name }}">
                    @else
                        <svg viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="8" r="3"></circle><path d="M5.5 20a6.5 6.5 0 0 1 13 0"></path></svg>
                    @endif
                </span>
                <span class="admin-account-copy">
                    <strong>{{ $currentAdmin?->name }}</strong>
                    <small>Pengelola Toko</small>
                </span>
                <span class="admin-online-badge">Online</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="admin-logout-button" type="submit" data-tooltip="Keluar Sesi">
                    <svg class="admin-logout-icon" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <path d="m16 17 5-5-5-5"></path>
                        <path d="M21 12H9"></path>
                    </svg>
                    <span class="admin-logout-text">Keluar Sesi</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="admin-workspace">
        @php
            $adminUnreadCount = 0;
            $adminHeaderNotifications = collect();

            if (auth()->check()) {
                $adminUnreadCount = \App\Models\Notification::query()
                    ->where('user_id', auth()->id())
                    ->unread()
                    ->count();

                $adminHeaderNotifications = \App\Models\Notification::query()
                    ->where('user_id', auth()->id())
                    ->latest()
                    ->take(6)
                    ->get();
            }
        @endphp

        <header class="admin-topbar">
            <button
                type="button"
                class="admin-mobile-menu-toggle"
                data-admin-mobile-sidebar-toggle
                aria-label="Tampilkan Menu Navigasi"
                title="Menu Navigasi"
                aria-controls="admin-sidebar"
                aria-expanded="false"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M3 6h18"></path>
                    <path d="M3 12h18"></path>
                    <path d="M3 18h18"></path>
                </svg>
            </button>
            <a class="admin-mobile-brand" href="{{ route('admin.dashboard') }}">
                <img
                    src="{{ asset('images/dapurunda.webp') }}"
                    alt="Dapur Unda Artisanal Bakery"
                    class="admin-mobile-brand-logo"
                >
                Dapur Unda <span>Admin</span>
            </a>

            <div class="du-admin-notif-topbar-group">
                <a href="{{ url('/') }}" target="_blank" rel="noopener" class="du-btn-preview-store" title="Buka halaman toko di tab baru">
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                        <polyline points="15 3 21 3 21 9"></polyline>
                        <line x1="10" y1="14" x2="21" y2="3"></line>
                    </svg>
                    <span>Lihat Toko</span>
                </a>

                <div class="du-admin-notif-wrap" data-du-admin-notif-wrapper>
                    <button
                        type="button"
                        class="du-admin-notif-bell-btn"
                        aria-label="Notifikasi Admin{{ $adminUnreadCount > 0 ? ', ' . $adminUnreadCount . ' belum dibaca' : '' }}"
                        aria-expanded="false"
                        aria-controls="du-admin-notif-dropdown"
                        title="Notifikasi"
                        data-du-admin-notif-toggle
                    >
                        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                            <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"></path>
                        </svg>
                        @if ($adminUnreadCount > 0)
                            <span class="du-admin-notif-badge" data-du-admin-notif-badge>{{ $adminUnreadCount > 99 ? '99+' : $adminUnreadCount }}</span>
                        @endif
                    </button>

                    <div id="du-admin-notif-dropdown" class="du-admin-notif-dropdown" data-du-admin-notif-dropdown hidden>
                        <div class="du-admin-notif-dropdown-header">
                            <p class="du-admin-notif-dropdown-title">Notifikasi</p>
                            @if ($adminUnreadCount > 0)
                                <form method="POST" action="{{ route('admin.notifications.read-all') }}" class="du-admin-notif-mark-all-form" data-du-admin-notif-mark-all-form>
                                    @csrf
                                    <button type="submit" class="du-admin-notif-mark-all-btn" data-du-admin-notif-mark-all-btn>Tandai semua sudah dibaca</button>
                                </form>
                            @endif
                        </div>

                        <div class="du-admin-notif-dropdown-list">
                            @forelse ($adminHeaderNotifications as $notification)
                                <form method="POST" action="{{ route('admin.notifications.read', $notification) }}" class="du-admin-notif-dropdown-form">
                                    @csrf
                                    <button type="submit" class="du-admin-notif-dropdown-item {{ $notification->isUnread() ? 'du-admin-notif-is-unread' : '' }}">
                                        <span class="du-admin-notif-item-dot" aria-hidden="true"></span>
                                        <span class="du-admin-notif-item-body">
                                            <span class="du-admin-notif-item-title">{{ $notification->title }}</span>
                                            <span class="du-admin-notif-item-msg">{{ $notification->message }}</span>
                                            <span class="du-admin-notif-item-time">{{ $notification->created_at->timezone('Asia/Jakarta')->diffForHumans() }}</span>
                                        </span>
                                    </button>
                                </form>
                            @empty
                                <div class="du-admin-notif-dropdown-empty">
                                    Belum ada notifikasi pesanan masuk.
                                </div>
                            @endforelse
                        </div>

                        <div class="du-admin-notif-dropdown-footer">
                            <a class="du-admin-notif-dropdown-footer-link" href="{{ route('admin.notifications.index') }}">Lihat Semua Notifikasi</a>
                        </div>
                    </div>
                </div>

                <a
                    href="{{ route('admin.profile.edit') }}"
                    @class(['admin-topbar-avatar', 'is-active' => $isAdminProfileActive])
                    aria-label="Profil Admin — {{ $currentAdmin?->name }}"
                    title="Profil Admin"
                    @if ($isAdminProfileActive) aria-current="page" @endif
                >
                    @if ($currentAdmin?->avatar_url)
                        <img src="{{ $currentAdmin->avatar_url }}" alt="Foto profil {{ $currentAdmin->name }}">
                    @else
                        <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3"></circle><path d="M5.5 20a6.5 6.5 0 0 1 13 0"></path></svg>
                    @endif
                </a>
            </div>
        </header>

        <main class="admin-main">
            <div class="du-admin-page-stage" data-admin-page-stage>
                @yield('content')
            </div>
        </main>
    </div>
    <script src="{{ asset('js/admin-notifications.js') }}" defer></script>
    <script src="{{ asset('js/admin.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
