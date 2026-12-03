@extends('layouts.customer')

@section('title', 'Notifikasi Saya — Toko Dapur Unda')

@section('content')
    @include('components.customer.header')

    <main class="page-main du-notif-page">
        <div class="du-notif-shell">
            <header class="du-notif-page-header">
                <div>
                    <p class="du-notif-eyebrow">Pembaruan Pesanan</p>
                    <h1>Notifikasi Saya</h1>
                    <p class="du-notif-subtitle">
                        Pantau setiap perubahan status pembayaran dan pengemasan pesanan Anda.
                    </p>
                </div>

                <div class="du-notif-header-actions">
                    <span class="du-notif-unread-pill">{{ $unreadCount }} Belum Dibaca</span>
                    @if ($unreadCount > 0)
                        <form method="POST" action="{{ route('notifications.read-all') }}">
                            @csrf
                            <button type="submit" class="du-notif-btn-read-all">Tandai Semua Sudah Dibaca</button>
                        </form>
                    @endif
                </div>
            </header>

            @if (session('status'))
                <div class="du-notif-feedback" role="status">{{ session('status') }}</div>
            @endif

            @if ($notifications->isNotEmpty())
                <div class="du-notif-list">
                    @foreach ($notifications as $notification)
                        @php
                            $isUnread = $notification->isUnread();
                        @endphp
                        <article class="du-notif-card {{ $isUnread ? 'du-notif-is-unread' : '' }}">
                            <form method="POST" action="{{ route('notifications.read', $notification) }}" class="du-notif-card-form">
                                @csrf
                                <button type="submit" class="du-notif-card-trigger">
                                    <div class="du-notif-card-icon" aria-hidden="true">
                                        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                        </svg>
                                    </div>
                                    <div class="du-notif-card-content">
                                        <div class="du-notif-card-top">
                                            <h2 class="du-notif-card-title">{{ $notification->title }}</h2>
                                            @if ($isUnread)
                                                <span class="du-notif-badge-new">Belum Dibaca</span>
                                            @else
                                                <span class="du-notif-badge-read">Sudah Dibaca</span>
                                            @endif
                                        </div>
                                        <p class="du-notif-card-msg">{{ $notification->message }}</p>
                                        <span class="du-notif-card-time">
                                            {{ $notification->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
                                        </span>
                                    </div>
                                </button>
                            </form>

                            @if ($isUnread)
                                <div class="du-notif-card-side">
                                    <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                        @csrf
                                        <input type="hidden" name="stay" value="1">
                                        <button type="submit" class="du-notif-btn-single">Tandai dibaca</button>
                                    </form>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                <div class="du-notif-pagination">
                    {{ $notifications->links() }}
                </div>
            @else
                <div class="du-notif-empty">
                    <h2>Belum ada notifikasi</h2>
                    <p>Anda akan menerima pembaruan di sini saat pesanan dibuat, dibayar, dikemas, dan siap diambil.</p>
                    <a href="{{ route('home') }}#katalog" class="du-notif-btn-cta">Jelajahi Katalog Menu</a>
                </div>
            @endif
        </div>
    </main>

    @include('components.customer.footer')
@endsection
