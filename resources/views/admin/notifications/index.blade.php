@extends('layouts.admin')

@section('title', 'Notifikasi Admin — Dapur Unda')

@section('content')
    <div class="du-admin-notif-page">
        <header class="du-admin-notif-page-header">
            <div>
                <p class="du-admin-notif-eyebrow">Aktivitas Toko</p>
                <h1 class="du-admin-notif-page-title">Notifikasi Pesanan</h1>
                <p class="du-admin-notif-subtitle">
                    Pantau pesanan baru yang masuk dan klik notifikasi untuk membuka detail pesanan terkait.
                </p>
            </div>

            <div class="du-admin-notif-header-actions">
                <span class="du-admin-notif-unread-pill">{{ $unreadCount }} Belum Dibaca</span>
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                        @csrf
                        <button type="submit" class="du-admin-notif-btn-read-all">Tandai Semua Sudah Dibaca</button>
                    </form>
                @endif
            </div>
        </header>

        @if (session('status'))
            <div class="du-admin-notif-feedback" role="status">{{ session('status') }}</div>
        @endif

        @if ($notifications->isNotEmpty())
            <div class="du-admin-notif-list">
                @foreach ($notifications as $notification)
                    @php
                        $isUnread = $notification->isUnread();
                    @endphp
                    <article class="du-admin-notif-card {{ $isUnread ? 'du-admin-notif-is-unread' : '' }}">
                        <form method="POST" action="{{ route('admin.notifications.read', $notification) }}" class="du-admin-notif-card-form">
                            @csrf
                            <button type="submit" class="du-admin-notif-card-trigger">
                                <div class="du-admin-notif-card-icon" aria-hidden="true">
                                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                    </svg>
                                </div>
                                <div class="du-admin-notif-card-content">
                                    <div class="du-admin-notif-card-top">
                                        <h2 class="du-admin-notif-card-title">{{ $notification->title }}</h2>
                                        @if ($isUnread)
                                            <span class="du-admin-notif-badge-new">Belum Dibaca</span>
                                        @else
                                            <span class="du-admin-notif-badge-read">Sudah Dibaca</span>
                                        @endif
                                    </div>
                                    <p class="du-admin-notif-card-msg">{{ $notification->message }}</p>
                                    <span class="du-admin-notif-card-time">
                                        {{ $notification->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
                                    </span>
                                </div>
                            </button>
                        </form>

                        @if ($isUnread)
                            <div class="du-admin-notif-card-side">
                                <form method="POST" action="{{ route('admin.notifications.read', $notification) }}">
                                    @csrf
                                    <input type="hidden" name="stay" value="1">
                                    <button type="submit" class="du-admin-notif-btn-single">Tandai dibaca</button>
                                </form>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            <div class="du-admin-notif-pagination">
                {{ $notifications->links() }}
            </div>
        @else
            <div class="du-admin-notif-empty">
                <h2 class="du-admin-notif-empty-title">Belum ada notifikasi</h2>
                <p class="du-admin-notif-empty-copy">Notifikasi akan muncul di sini setiap kali ada pesanan baru masuk dari pelanggan.</p>
                <a href="{{ route('admin.orders.index') }}" class="du-admin-notif-btn-cta">Lihat Daftar Pesanan</a>
            </div>
        @endif
    </div>
@endsection
