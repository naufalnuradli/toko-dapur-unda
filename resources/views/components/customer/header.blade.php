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
    $isCustomer = auth()->check() && auth()->user()->role === 'customer';
    $headerCartCount = $isCustomer ? app(\App\Services\CartService::class)->getItemCount(auth()->user()) : 0;
    $headerUnreadCount = 0;
    $headerNotifications = collect();

    if ($isCustomer) {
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
            <img src="{{ asset('images/dapurunda.webp') }}" alt="Dapur Unda Artisanal Bakery" class="brand-logo">
        </a>

        <nav class="primary-nav" aria-label="Navigasi utama">
            <a @class(['nav-link', 'is-active' => request()->routeIs('home')]) @if (request()->routeIs('home'))
            aria-current="page" @endif data-nav-section="beranda" href="{{ route('home') }}">Beranda</a>
            <a class="nav-link" data-nav-section="katalog" href="{{ route('home') }}#katalog">Katalog</a>
            <a @class(['nav-link', 'is-active' => request()->routeIs('orders.*')]) @if (request()->routeIs('orders.*'))
            aria-current="page" @endif href="{{ route('orders.index') }}">Pesanan</a>
        </nav>

        <div class="header-actions">
            @if ($isAdminPreview)
                <a class="header-auth-link header-auth-link-primary" href="{{ route('admin.dashboard') }}">Kembali ke
                    Admin</a>
            @elseif ($isCustomer)
                <a class="cart-button" href="{{ route('cart.index') }}"
                    aria-label="Keranjang, {{ $headerCartCount }} {{ $headerCartCount === 0 ? 'item' : 'jenis produk' }}"
                    data-cart-link>
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L22 8H6"></path>
                        <circle cx="10" cy="20" r="1"></circle>
                        <circle cx="18" cy="20" r="1"></circle>
                    </svg>
                    <span class="cart-count" data-cart-count{{ $headerCartCount === 0 ? ' hidden' : '' }}>{{ $headerCartCount }}</span>
                </a>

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
            @endif

            @guest
                <div class="header-auth-links">
                    <a class="header-auth-link" href="{{ route('login') }}">Masuk</a>
                    <a class="header-auth-link header-auth-link-primary" href="{{ route('register') }}">Daftar</a>
                </div>
            @else
                <div class="profile-chip">
                    <a @class(['profile-chip-link', 'is-active' => $isAdminPreview ? request()->routeIs('admin.profile.*') : request()->routeIs('customer.profile.*')])
                        href="{{ $isAdminPreview ? route('admin.profile.edit') : route('customer.profile.edit') }}"
                        aria-label="Profil saya" title="Lihat & ubah profil" @if ($isAdminPreview ? request()->routeIs('admin.profile.*') : request()->routeIs('customer.profile.*'))
                        aria-current="page" @endif>
                        <span class="profile-avatar" aria-hidden="true">
                            @if (auth()->user()->avatar_url)
                                <img src="{{ auth()->user()->avatar_url }}" alt="Foto profil {{ auth()->user()->name }}"
                                    class="profile-avatar-img">
                            @else
                                <svg viewBox="0 0 24 24">
                                    <circle cx="12" cy="8" r="3"></circle>
                                    <path d="M5.5 20a6.5 6.5 0 0 1 13 0"></path>
                                </svg>
                            @endif
                        </span>
                        <span class="profile-copy">
                            <span class="profile-name">{{ auth()->user()->name }}</span>
                            @if ($isAdminPreview)
                                <span class="profile-role">Admin</span>
                            @endif
                        </span>
                    </a>
                    <button
                        type="button"
                        class="header-logout-button"
                        title="Keluar"
                        aria-label="Keluar"
                        data-logout-modal-open
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                    </button>
                </div>
            @endguest

            <details class="mobile-profile-menu">
                <summary aria-label="Menu profil" title="Menu profil">
                    @if (auth()->check() && auth()->user()->avatar_url)
                        <img src="{{ auth()->user()->avatar_url }}" alt="Foto profil {{ auth()->user()->name }}"
                            class="mobile-profile-avatar-img">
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
                        <button type="button" data-logout-modal-open>Keluar</button>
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
    @if ($isCustomer)
        <a @class(['mobile-nav-link', 'mobile-cart-link', 'is-active' => request()->routeIs('cart.*')])
            @if (request()->routeIs('cart.*')) aria-current="page" @endif
            href="{{ route('cart.index') }}"
            aria-label="Keranjang, {{ $headerCartCount }} {{ $headerCartCount === 0 ? 'item' : 'jenis produk' }}"
            data-cart-link>
            <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                <path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L22 8H6"></path>
                <circle cx="10" cy="20" r="1"></circle>
                <circle cx="18" cy="20" r="1"></circle>
            </svg>
            <span class="mobile-cart-badge" data-cart-count{{ $headerCartCount === 0 ? ' hidden' : '' }}>{{ $headerCartCount }}</span>
            <span>Keranjang</span>
        </a>
    @endif
</nav>

@if (request()->routeIs('home'))
    <script>
        (() => {
            const hashSection = window.location.hash.replace(/^#/, '');
            if (!hashSection) {
                return;
            }

            const sectionLinks = document.querySelectorAll('[data-nav-section]');
            const hasMatchingLink = Array.from(sectionLinks).some(
                (link) => link.dataset.navSection === hashSection
            );

            if (!hasMatchingLink && !document.getElementById(hashSection)) {
                return;
            }

            sectionLinks.forEach((link) => {
                const isMatch = link.dataset.navSection === hashSection;
                link.classList.toggle('is-active', isMatch);

                if (isMatch) {
                    link.setAttribute('aria-current', hashSection === 'beranda' ? 'page' : 'location');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        })();
    </script>
@endif