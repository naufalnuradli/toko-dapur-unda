@extends('layouts.customer')

@section('title', 'Profil Saya — Toko Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-profile.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/customer-profile.js') }}" defer></script>
@endpush

@section('content')
    @include('components.customer.header')

    <main class="page-main du-profile-page">
        <div class="main-content du-profile-container">
            <nav class="du-profile-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="product-back-link">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Kembali ke Beranda</span>
                </a>
            </nav>

            <header class="du-profile-header">
                <p class="du-profile-eyebrow">AKUN PELANGGAN</p>
                <h1>Profil Saya</h1>
                <p>Kelola informasi kontak untuk kemudahan pengambilan pesanan di toko serta perbarui kata sandi akun Anda secara berkala.</p>
            </header>

            <div class="du-profile-layout">
                <aside class="du-profile-sidebar" aria-label="Ringkasan akun">
                    <div class="du-profile-card du-profile-summary-card">
                        <div class="du-profile-identity">
                            <div class="du-profile-avatar">
                                <img
                                    src="{{ $user->avatar_url ?? '' }}"
                                    alt="Foto profil {{ $user->name }}"
                                    class="du-profile-avatar-img"
                                    data-du-avatar-preview
                                    @if (! $user->avatar_url) hidden @endif
                                >
                                <span
                                    class="du-profile-avatar-initials"
                                    data-du-avatar-initials
                                    aria-hidden="true"
                                    @if ($user->avatar_url) hidden @endif
                                >{{ $userInitials }}</span>
                            </div>
                            <div class="du-profile-identity-copy">
                                <div class="du-profile-identity-top">
                                    <h2 class="du-profile-identity-name">{{ $user->name }}</h2>
                                    <span class="du-profile-status-badge">
                                        <span class="du-profile-status-dot" aria-hidden="true"></span>
                                        <span>Aktif</span>
                                    </span>
                                </div>
                                <p class="du-profile-identity-email">{{ $user->email }}</p>
                                <p class="du-profile-identity-joined">
                                    Bergabung sejak {{ $user->created_at?->timezone('Asia/Jakarta')->format('d M Y') ?? '-' }}
                                </p>
                            </div>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('customer.profile.avatar') }}"
                            enctype="multipart/form-data"
                            class="du-profile-avatar-form"
                        >
                            @csrf
                            @method('PATCH')

                            <div class="du-profile-avatar-controls">
                                <input
                                    id="du-profile-avatar-input"
                                    name="avatar"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="du-profile-avatar-input"
                                    data-du-avatar-input
                                >
                                <label for="du-profile-avatar-input" class="du-profile-avatar-picker">
                                    {{ $user->avatar_url ? 'Ganti Foto' : 'Pilih Foto' }}
                                </label>
                                <button type="submit" class="du-profile-avatar-submit" data-du-avatar-submit>
                                    Simpan Foto
                                </button>
                            </div>

                            <p class="du-profile-avatar-hint" data-du-avatar-filename>
                                JPG, PNG, atau WEBP (maks. 2 MB).
                            </p>

                            @if (session('avatar_status'))
                                <div class="du-profile-alert du-profile-alert-success du-profile-alert-compact" role="status" data-du-alert>
                                    <svg class="du-profile-alert-icon" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M20 6 9 17l-5-5"></path>
                                    </svg>
                                    <span class="du-profile-alert-text">{{ session('avatar_status') }}</span>
                                </div>
                            @endif

                            @error('avatar')
                                <p class="du-profile-error">{{ $message }}</p>
                            @enderror
                        </form>

                        <div class="du-profile-activity">
                            @if ($activeOrder)
                                @php
                                    $activeStatusMeta = match ($activeOrder->order_status) {
                                        \App\Models\Order::STATUS_AWAITING_PAYMENT => [
                                            'label' => 'Menunggu Pembayaran',
                                            'class' => 'du-profile-order-badge--pending',
                                        ],
                                        \App\Models\Order::STATUS_AWAITING_PROCESSING => [
                                            'label' => 'Pesanan Masuk',
                                            'class' => 'du-profile-order-badge--processing',
                                        ],
                                        \App\Models\Order::STATUS_PACKAGED => [
                                            'label' => 'Sedang Dikemas',
                                            'class' => 'du-profile-order-badge--processing',
                                        ],
                                        \App\Models\Order::STATUS_READY_FOR_PICKUP => [
                                            'label' => 'Siap Diambil',
                                            'class' => 'du-profile-order-badge--ready',
                                        ],
                                        default => [
                                            'label' => 'Pesanan Aktif',
                                            'class' => 'du-profile-order-badge--processing',
                                        ],
                                    };

                                    $isCashOrder = in_array(strtolower((string) $activeOrder->payment_method), ['cash', 'tunai', 'cod', 'tunai_di_toko'], true);
                                    $paymentBadgeLabel = match (true) {
                                        $activeOrder->payment_status === \App\Models\Order::PAYMENT_STATUS_PAID => 'Lunas',
                                        $isCashOrder => 'Tunai di Toko',
                                        $activeOrder->payment_status === \App\Models\Order::PAYMENT_STATUS_PENDING => 'Menunggu Pembayaran',
                                        default => 'Belum Lunas',
                                    };
                                @endphp

                                <div class="du-profile-active-order">
                                    <div class="du-profile-active-order-head">
                                        <span class="du-profile-active-order-kicker">Pesanan Aktif</span>
                                        <span class="du-profile-active-order-id">#{{ $activeOrder->id }}</span>
                                    </div>
                                    <div class="du-profile-active-order-badges">
                                        <span class="du-profile-order-badge {{ $activeStatusMeta['class'] }}">
                                            {{ $activeStatusMeta['label'] }}
                                        </span>
                                        <span class="du-profile-order-badge du-profile-order-badge--payment">
                                            {{ $paymentBadgeLabel }}
                                        </span>
                                    </div>
                                    <p class="du-profile-active-order-total">
                                        Total: <strong>Rp {{ number_format($activeOrder->total_amount, 0, ',', '.') }}</strong>
                                    </p>
                                </div>

                                <a href="{{ route('orders.index') }}" class="du-profile-orders-link">
                                    <span>Lihat Pesanan Aktif</span>
                                    <svg class="du-profile-link-icon" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M5 12h14"></path>
                                        <path d="m12 5 7 7-7 7"></path>
                                    </svg>
                                </a>
                            @else
                                <div class="du-profile-activity-stat">
                                    <span class="du-profile-activity-value">{{ $completedOrdersCount }}</span>
                                    <span class="du-profile-activity-label">Pesanan Selesai</span>
                                </div>
                                <a href="{{ route('orders.index', ['tab' => 'history']) }}" class="du-profile-orders-link">
                                    <span>Lihat Riwayat Pesanan</span>
                                    <svg class="du-profile-link-icon" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M5 12h14"></path>
                                        <path d="m12 5 7 7-7 7"></path>
                                    </svg>
                                </a>
                            @endif
                        </div>

                        <div class="du-profile-pickup-note">
                            <div class="du-profile-pickup-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24">
                                    <path d="M6 7h12l1 13H5L6 7Z"></path>
                                    <path d="M9 7V6a3 3 0 0 1 6 0v1"></path>
                                </svg>
                            </div>
                            <p>
                                Seluruh pesanan di Toko Dapur Unda menggunakan layanan <strong>Ambil di Toko (Self-Pickup)</strong>. Anda tidak perlu mengisi alamat pengiriman.
                            </p>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="du-profile-logout-form">
                            @csrf
                            <button type="submit" class="du-profile-logout-btn">
                                <svg class="du-profile-logout-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                    <path d="m16 17 5-5-5-5"></path>
                                    <path d="M21 12H9"></path>
                                </svg>
                                <span>Keluar dari Akun</span>
                            </button>
                        </form>
                    </div>
                </aside>

                <div class="du-profile-forms">
                    <section class="du-profile-card" aria-labelledby="du-profile-info-title">
                        <div class="du-profile-card-head">
                            <div class="du-profile-card-icon" aria-hidden="true">
                                <svg class="du-profile-card-icon-svg" viewBox="0 0 24 24">
                                    <circle cx="12" cy="8" r="3.5"></circle>
                                    <path d="M5 20a7 7 0 0 1 14 0"></path>
                                </svg>
                            </div>
                            <div>
                                <h2 id="du-profile-info-title" class="du-profile-card-title">Informasi Akun</h2>
                                <p class="du-profile-card-desc">Perbarui nama lengkap, alamat email, dan nomor WhatsApp aktif Anda.</p>
                            </div>
                        </div>

                        @if (session('profile_status'))
                            <div class="du-profile-alert du-profile-alert-success" role="status" data-du-alert>
                                <svg class="du-profile-alert-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M20 6 9 17l-5-5"></path>
                                </svg>
                                <span class="du-profile-alert-text">{{ session('profile_status') }}</span>
                                <button type="button" class="du-profile-alert-close" aria-label="Tutup notifikasi" data-du-alert-close>
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M18 6 6 18"></path>
                                        <path d="m6 6 12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        @endif

                        @if ($errors->hasAny(['name', 'email', 'whatsapp']))
                            <div class="du-profile-alert du-profile-alert-error" role="alert" data-du-alert>
                                <svg class="du-profile-alert-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"></circle>
                                    <path d="M12 8v5"></path>
                                    <path d="M12 16h.01"></path>
                                </svg>
                                <span class="du-profile-alert-text">Gagal memperbarui informasi akun. Periksa kembali isian yang ditandai.</span>
                                <button type="button" class="du-profile-alert-close" aria-label="Tutup notifikasi" data-du-alert-close>
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M18 6 6 18"></path>
                                        <path d="m6 6 12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        @endif

                        <form class="du-profile-form" method="POST" action="{{ route('customer.profile.update') }}">
                            @csrf
                            @method('PUT')

                            <div class="du-profile-field">
                                <label class="du-profile-label" for="du-profile-name">Nama Lengkap</label>
                                <input
                                    id="du-profile-name"
                                    name="name"
                                    type="text"
                                    class="du-profile-input @error('name') du-profile-input-invalid @enderror"
                                    value="{{ old('name', $user->name) }}"
                                    placeholder="Masukkan nama lengkap"
                                    autocomplete="name"
                                    maxlength="255"
                                    required
                                    @if ($errors->has('name')) aria-invalid="true" aria-describedby="du-profile-name-error" @endif
                                >
                                @error('name')
                                    <p class="du-profile-error" id="du-profile-name-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="du-profile-field">
                                <label class="du-profile-label" for="du-profile-email">Email</label>
                                <input
                                    id="du-profile-email"
                                    name="email"
                                    type="email"
                                    class="du-profile-input @error('email') du-profile-input-invalid @enderror"
                                    value="{{ old('email', $user->email) }}"
                                    placeholder="nama@email.com"
                                    autocomplete="email"
                                    maxlength="255"
                                    required
                                    @if ($errors->has('email')) aria-invalid="true" aria-describedby="du-profile-email-hint du-profile-email-error" @else aria-describedby="du-profile-email-hint" @endif
                                >
                                <p class="du-profile-hint" id="du-profile-email-hint">Digunakan untuk masuk ke akun dan notifikasi pesanan.</p>
                                @error('email')
                                    <p class="du-profile-error" id="du-profile-email-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="du-profile-field">
                                <label class="du-profile-label" for="du-profile-whatsapp">Nomor WhatsApp / Telepon</label>
                                <input
                                    id="du-profile-whatsapp"
                                    name="whatsapp"
                                    type="tel"
                                    class="du-profile-input @error('whatsapp') du-profile-input-invalid @enderror"
                                    value="{{ old('whatsapp', $user->whatsapp) }}"
                                    placeholder="08xxxxxxxxxx"
                                    autocomplete="tel"
                                    inputmode="tel"
                                    maxlength="20"
                                    required
                                    @if ($errors->has('whatsapp')) aria-invalid="true" aria-describedby="du-profile-whatsapp-hint du-profile-whatsapp-error" @else aria-describedby="du-profile-whatsapp-hint" @endif
                                >
                                <p class="du-profile-hint" id="du-profile-whatsapp-hint">Digunakan untuk konfirmasi pengambilan pesanan di Toko Dapur Unda. Format: 08, 628, atau +628.</p>
                                @error('whatsapp')
                                    <p class="du-profile-error" id="du-profile-whatsapp-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="du-profile-actions">
                                <button type="submit" class="du-profile-submit">Simpan Perubahan</button>
                            </div>
                        </form>
                    </section>

                    <section class="du-profile-card" aria-labelledby="du-profile-password-title">
                        <div class="du-profile-card-head">
                            <div class="du-profile-card-icon" aria-hidden="true">
                                <svg class="du-profile-card-icon-svg" viewBox="0 0 24 24">
                                    <rect x="4" y="11" width="16" height="9" rx="2"></rect>
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
                                </svg>
                            </div>
                            <div>
                                <h2 id="du-profile-password-title" class="du-profile-card-title">Ubah Kata Sandi</h2>
                                <p class="du-profile-card-desc">Pastikan kata sandi baru kuat dan tidak digunakan di layanan lain.</p>
                            </div>
                        </div>

                        @if (session('password_status'))
                            <div class="du-profile-alert du-profile-alert-success" role="status" data-du-alert>
                                <svg class="du-profile-alert-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M20 6 9 17l-5-5"></path>
                                </svg>
                                <span class="du-profile-alert-text">{{ session('password_status') }}</span>
                                <button type="button" class="du-profile-alert-close" aria-label="Tutup notifikasi" data-du-alert-close>
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M18 6 6 18"></path>
                                        <path d="m6 6 12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        @endif

                        @if ($errors->hasAny(['current_password', 'password', 'password_confirmation']))
                            <div class="du-profile-alert du-profile-alert-error" role="alert" data-du-alert>
                                <svg class="du-profile-alert-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"></circle>
                                    <path d="M12 8v5"></path>
                                    <path d="M12 16h.01"></path>
                                </svg>
                                <span class="du-profile-alert-text">Gagal memperbarui kata sandi. Periksa kembali isian Anda.</span>
                                <button type="button" class="du-profile-alert-close" aria-label="Tutup notifikasi" data-du-alert-close>
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M18 6 6 18"></path>
                                        <path d="m6 6 12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        @endif

                        <form class="du-profile-form" method="POST" action="{{ route('customer.profile.password') }}">
                            @csrf
                            @method('PUT')

                            <div class="du-profile-field">
                                <label class="du-profile-label" for="du-profile-current-password">Password Saat Ini</label>
                                <div class="du-profile-password-wrap">
                                    <input
                                        id="du-profile-current-password"
                                        name="current_password"
                                        type="password"
                                        class="du-profile-input du-profile-input-password @error('current_password') du-profile-input-invalid @enderror"
                                        placeholder="Masukkan password saat ini"
                                        autocomplete="current-password"
                                        required
                                        @if ($errors->has('current_password')) aria-invalid="true" aria-describedby="du-profile-current-password-error" @endif
                                    >
                                    <button
                                        type="button"
                                        class="du-profile-password-toggle"
                                        data-du-password-toggle="du-profile-current-password"
                                        aria-label="Tampilkan password"
                                        aria-pressed="false"
                                    >
                                        <svg class="du-profile-eye-open" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <svg class="du-profile-eye-closed" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="m3 3 18 18"></path>
                                            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
                                            <path d="M9.9 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a16.8 16.8 0 0 1-3.4 4.4"></path>
                                            <path d="M6.6 6.6A17 17 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.4-1"></path>
                                        </svg>
                                    </button>
                                </div>
                                @error('current_password')
                                    <p class="du-profile-error" id="du-profile-current-password-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="du-profile-field">
                                <label class="du-profile-label" for="du-profile-new-password">Password Baru</label>
                                <div class="du-profile-password-wrap">
                                    <input
                                        id="du-profile-new-password"
                                        name="password"
                                        type="password"
                                        class="du-profile-input du-profile-input-password @error('password') du-profile-input-invalid @enderror"
                                        placeholder="Minimal 12 karakter"
                                        autocomplete="new-password"
                                        required
                                        @if ($errors->has('password')) aria-invalid="true" aria-describedby="du-profile-password-hint du-profile-new-password-error" @else aria-describedby="du-profile-password-hint" @endif
                                    >
                                    <button
                                        type="button"
                                        class="du-profile-password-toggle"
                                        data-du-password-toggle="du-profile-new-password"
                                        aria-label="Tampilkan password"
                                        aria-pressed="false"
                                    >
                                        <svg class="du-profile-eye-open" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <svg class="du-profile-eye-closed" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="m3 3 18 18"></path>
                                            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
                                            <path d="M9.9 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a16.8 16.8 0 0 1-3.4 4.4"></path>
                                            <path d="M6.6 6.6A17 17 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.4-1"></path>
                                        </svg>
                                    </button>
                                </div>
                                <p class="du-profile-hint" id="du-profile-password-hint">Minimal 12 karakter, berisi huruf besar, huruf kecil, angka, dan simbol.</p>
                                @error('password')
                                    <p class="du-profile-error" id="du-profile-new-password-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="du-profile-field">
                                <label class="du-profile-label" for="du-profile-password-confirmation">Konfirmasi Password Baru</label>
                                <div class="du-profile-password-wrap">
                                    <input
                                        id="du-profile-password-confirmation"
                                        name="password_confirmation"
                                        type="password"
                                        class="du-profile-input du-profile-input-password @error('password_confirmation') du-profile-input-invalid @enderror"
                                        placeholder="Ulangi password baru"
                                        autocomplete="new-password"
                                        required
                                        @if ($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="du-profile-password-confirmation-error" @endif
                                    >
                                    <button
                                        type="button"
                                        class="du-profile-password-toggle"
                                        data-du-password-toggle="du-profile-password-confirmation"
                                        aria-label="Tampilkan password"
                                        aria-pressed="false"
                                    >
                                        <svg class="du-profile-eye-open" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <svg class="du-profile-eye-closed" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="m3 3 18 18"></path>
                                            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
                                            <path d="M9.9 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a16.8 16.8 0 0 1-3.4 4.4"></path>
                                            <path d="M6.6 6.6A17 17 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.4-1"></path>
                                        </svg>
                                    </button>
                                </div>
                                @error('password_confirmation')
                                    <p class="du-profile-error" id="du-profile-password-confirmation-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="du-profile-actions">
                                <button type="submit" class="du-profile-submit">Simpan Password Baru</button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </div>
    </main>

    @include('components.customer.footer')
@endsection
