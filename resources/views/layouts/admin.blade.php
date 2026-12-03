<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fff8f6">
    <title>@yield('title', 'Admin — Dapur Unda')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin-products.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-notifications.css') }}">
    @stack('styles')
</head>
<body class="admin-body">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
            <span class="admin-brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M4 13c0-4.4 3.6-8 8-8s8 3.6 8 8v4H4v-4Z"></path><path d="M8 11v2m4-4v4m4-2v2M3 19h18"></path></svg>
            </span>
            <span><strong>Dapur Unda</strong><small>ADMIN PANEL</small></span>
        </a>

        <p class="sidebar-label">Navigasi Utama</p>
        <nav class="admin-navigation" aria-label="Navigasi admin">
            <a
                @class(['admin-navigation-link', 'is-active' => request()->routeIs('admin.dashboard')])
                href="{{ route('admin.dashboard') }}"
                @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif
            >
                <span class="admin-navigation-icon" aria-hidden="true"><img src="{{ asset('images/admin/dashboard/nav-dashboard.svg') }}" alt=""></span>
                Dashboard Ringkasan
            </a>
            <a
                @class(['admin-navigation-link', 'is-active' => request()->routeIs('admin.orders.*')])
                href="{{ route('admin.orders.index') }}"
                @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif
            >
                <span class="admin-navigation-icon" aria-hidden="true"><img src="{{ asset('images/admin/dashboard/nav-orders.svg') }}" alt=""></span>
                Kelola Pesanan
            </a>
            <a
                @class(['admin-navigation-link', 'is-active' => request()->routeIs('admin.products.*')])
                href="{{ route('admin.products.index') }}"
                @if (request()->routeIs('admin.products.*')) aria-current="page" @endif
            >
                <span class="admin-navigation-icon" aria-hidden="true"><img src="{{ asset('images/admin/dashboard/nav-products.svg') }}" alt=""></span>
                Kelola Produk &amp; Stok
            </a>
        </nav>

        <div class="admin-sidebar-account">
            <div class="admin-account-card">
                <span class="admin-account-avatar" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3"></circle><path d="M5.5 20a6.5 6.5 0 0 1 13 0"></path></svg>
                </span>
                <span class="admin-account-copy">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>Pengelola Toko</small>
                </span>
                <span class="admin-online-badge">Online</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="admin-logout-button" type="submit">
                    <img src="{{ asset('images/admin/dashboard/logout.svg') }}" alt="">
                    Keluar Sesi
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
            <a class="admin-mobile-brand" href="{{ route('admin.dashboard') }}">Dapur Unda <span>Admin</span></a>
            <span class="admin-search-placeholder" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                Cari pesanan, produk, atau pelanggan...
            </span>

            <div class="du-admin-notif-topbar-group">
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

                <span class="admin-topbar-avatar" aria-label="Masuk sebagai {{ auth()->user()->name }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3"></circle><path d="M5.5 20a6.5 6.5 0 0 1 13 0"></path></svg>
                </span>
            </div>
        </header>

        <main class="admin-main">
            @yield('content')
        </main>
    </div>
    <script src="{{ asset('js/admin-notifications.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
