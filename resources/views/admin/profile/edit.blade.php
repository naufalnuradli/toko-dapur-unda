@extends('layouts.admin')

@section('title', 'Profil Admin — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-profile.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-profile.js') }}" defer></script>
@endpush

@section('content')
    <div class="du-ap-page">
        <nav class="du-ap-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}" class="du-ap-back-link">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M19 12H5"></path>
                    <path d="m12 19-7-7 7-7"></path>
                </svg>
                <span>Kembali ke Dashboard Admin</span>
            </a>
        </nav>

        <header class="du-ap-header">
            <div>
                <p class="du-ap-eyebrow">AKUN PENGELOLA TOKO</p>
                <h1>Profil &amp; Pengaturan Akun Admin</h1>
                <p class="du-ap-subtitle">Kelola identitas pengelola toko, foto profil, serta keamanan kata sandi akun administrator.</p>
            </div>
        </header>

        @if (session('success'))
            <div class="du-ap-alert du-ap-alert-success" role="status" data-ap-alert>
                <svg class="du-ap-alert-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M20 6 9 17l-5-5"></path>
                </svg>
                <span class="du-ap-alert-text">{{ session('success') }}</span>
                <button type="button" class="du-ap-alert-close" aria-label="Tutup notifikasi" data-ap-alert-close>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
        @endif

        <div class="du-ap-grid">
            <aside class="du-ap-sidebar" aria-label="Kartu Identitas Admin">
                <section class="du-ap-card du-ap-identity-card">
                    <div class="du-ap-avatar-wrap">
                        <div class="du-ap-avatar">
                            <img
                                src="{{ $admin->avatar_url ?? '' }}"
                                alt="Foto profil {{ $admin->name }}"
                                class="du-ap-avatar-img"
                                data-ap-avatar-preview
                                @if (! $admin->avatar_url) hidden @endif
                            >
                            <span
                                class="du-ap-avatar-initials"
                                data-ap-avatar-initials
                                aria-hidden="true"
                                @if ($admin->avatar_url) hidden @endif
                            >{{ $adminInitials }}</span>
                        </div>
                        <span class="du-ap-role-badge">Administrator Toko</span>
                    </div>

                    <div class="du-ap-identity-info">
                        <h2 class="du-ap-identity-name">{{ $admin->name }}</h2>
                        <p class="du-ap-identity-email">{{ $admin->email }}</p>
                        @if ($admin->whatsapp)
                            <p class="du-ap-identity-phone">{{ $admin->whatsapp }}</p>
                        @endif
                    </div>

                    <div class="du-ap-meta-list">
                        <div class="du-ap-meta-item">
                            <span class="du-ap-meta-label">Status Sesi</span>
                            <span class="du-ap-status-pill">
                                <span class="du-ap-status-dot" aria-hidden="true"></span>
                                Online
                            </span>
                        </div>
                        <div class="du-ap-meta-item">
                            <span class="du-ap-meta-label">Bergabung Sejak</span>
                            <span class="du-ap-meta-value">
                                {{ $admin->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') ?? '-' }}
                            </span>
                        </div>
                    </div>

                    <div class="du-ap-stats-section">
                        <p class="du-ap-stats-heading">Ringkasan Operasional</p>
                        <div class="du-ap-stats-grid">
                            <div class="du-ap-stat-box">
                                <strong class="du-ap-stat-value">{{ $activeProductsCount }}</strong>
                                <span class="du-ap-stat-label">Produk Aktif</span>
                            </div>
                            <div class="du-ap-stat-box">
                                <strong class="du-ap-stat-value">{{ $todayOrdersCount }}</strong>
                                <span class="du-ap-stat-label">Pesanan Hari Ini</span>
                            </div>
                            <div class="du-ap-stat-box">
                                <strong class="du-ap-stat-value">{{ $completedOrdersCount }}</strong>
                                <span class="du-ap-stat-label">Pesanan Selesai</span>
                            </div>
                        </div>
                    </div>
                </section>
            </aside>

            <div class="du-ap-main-col">
                <section class="du-ap-card" aria-labelledby="du-ap-info-title">
                    <div class="du-ap-card-head">
                        <div class="du-ap-card-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24">
                                <circle cx="12" cy="8" r="3.5"></circle>
                                <path d="M5 20a7 7 0 0 1 14 0"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 id="du-ap-info-title" class="du-ap-card-title">Informasi Pribadi Admin</h2>
                            <p class="du-ap-card-desc">Perbarui nama lengkap, alamat email, nomor WhatsApp, dan foto profil Anda.</p>
                        </div>
                    </div>

                    @if ($errors->hasAny(['name', 'email', 'whatsapp', 'avatar']))
                        <div class="du-ap-alert du-ap-alert-error" role="alert" data-ap-alert>
                            <svg class="du-ap-alert-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 8v5"></path>
                                <path d="M12 16h.01"></path>
                            </svg>
                            <span class="du-ap-alert-text">Gagal menyimpan perubahan profil. Periksa kembali isian yang ditandai.</span>
                            <button type="button" class="du-ap-alert-close" aria-label="Tutup notifikasi" data-ap-alert-close>
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M18 6 6 18"></path>
                                    <path d="m6 6 12 12"></path>
                                </svg>
                            </button>
                        </div>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('admin.profile.update') }}"
                        enctype="multipart/form-data"
                        class="du-ap-form"
                    >
                        @csrf
                        @method('PUT')

                        <div class="du-ap-field-row">
                            <div class="du-ap-field">
                                <label class="du-ap-label" for="du-ap-name">Nama Lengkap</label>
                                <input
                                    id="du-ap-name"
                                    name="name"
                                    type="text"
                                    class="du-ap-input @error('name') du-ap-input-invalid @enderror"
                                    value="{{ old('name', $admin->name) }}"
                                    placeholder="Masukkan nama lengkap admin"
                                    autocomplete="name"
                                    maxlength="255"
                                    required
                                >
                                @error('name')
                                    <p class="du-ap-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="du-ap-field">
                                <label class="du-ap-label" for="du-ap-email">Alamat Email</label>
                                <input
                                    id="du-ap-email"
                                    name="email"
                                    type="email"
                                    class="du-ap-input @error('email') du-ap-input-invalid @enderror"
                                    value="{{ old('email', $admin->email) }}"
                                    placeholder="admin@dapurunda.com"
                                    autocomplete="email"
                                    maxlength="255"
                                    required
                                >
                                @error('email')
                                    <p class="du-ap-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="du-ap-field">
                            <label class="du-ap-label" for="du-ap-whatsapp">Nomor WhatsApp <span class="du-ap-optional">(Opsional)</span></label>
                            <input
                                id="du-ap-whatsapp"
                                name="whatsapp"
                                type="tel"
                                class="du-ap-input @error('whatsapp') du-ap-input-invalid @enderror"
                                value="{{ old('whatsapp', $admin->whatsapp) }}"
                                placeholder="08xxxxxxxxxx"
                                autocomplete="tel"
                                inputmode="tel"
                                maxlength="20"
                            >
                            <p class="du-ap-hint">Format nomor Indonesia yang valid (contoh: 081234567890 atau +6281234567890).</p>
                            @error('whatsapp')
                                <p class="du-ap-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="du-ap-field">
                            <label class="du-ap-label" for="du-ap-avatar-input">Foto Profil</label>
                            <input
                                type="hidden"
                                name="remove_avatar"
                                value="0"
                                data-ap-remove-avatar-input
                            >
                            <div class="du-ap-avatar-upload-box">
                                <input
                                    id="du-ap-avatar-input"
                                    name="avatar"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="du-ap-file-input"
                                    data-ap-avatar-input
                                >
                                <div class="du-ap-avatar-upload-actions">
                                    <label for="du-ap-avatar-input" class="du-ap-btn-secondary">
                                        {{ $admin->avatar_url ? 'Pilih Foto Baru' : 'Unggah Foto Profil' }}
                                    </label>
                                    @if ($admin->avatar_url)
                                        <button
                                            type="button"
                                            class="du-ap-btn-ghost-danger"
                                            data-ap-remove-avatar-btn
                                        >
                                            Hapus Foto Profil
                                        </button>
                                    @endif
                                </div>
                                <p class="du-ap-hint du-ap-avatar-filename" data-ap-avatar-filename>
                                    Format JPG, JPEG, PNG, atau WEBP (maks. 2 MB).
                                </p>
                            </div>
                            @error('avatar')
                                <p class="du-ap-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="du-ap-actions">
                            <button type="submit" class="du-ap-btn-primary">Simpan Perubahan Profil</button>
                        </div>
                    </form>
                </section>

                <section class="du-ap-card" aria-labelledby="du-ap-password-title">
                    <div class="du-ap-card-head">
                        <div class="du-ap-card-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24">
                                <rect x="4" y="11" width="16" height="9" rx="2"></rect>
                                <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 id="du-ap-password-title" class="du-ap-card-title">Keamanan &amp; Ganti Password</h2>
                            <p class="du-ap-card-desc">Gunakan kata sandi yang kuat dan unik untuk menjaga keamanan panel admin.</p>
                        </div>
                    </div>

                    @if ($errors->hasAny(['current_password', 'password', 'password_confirmation']))
                        <div class="du-ap-alert du-ap-alert-error" role="alert" data-ap-alert>
                            <svg class="du-ap-alert-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 8v5"></path>
                                <path d="M12 16h.01"></path>
                            </svg>
                            <span class="du-ap-alert-text">Gagal memperbarui password. Periksa kembali isian Anda.</span>
                            <button type="button" class="du-ap-alert-close" aria-label="Tutup notifikasi" data-ap-alert-close>
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M18 6 6 18"></path>
                                    <path d="m6 6 12 12"></path>
                                </svg>
                            </button>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.profile.password') }}" class="du-ap-form">
                        @csrf
                        @method('PUT')

                        <div class="du-ap-field">
                            <label class="du-ap-label" for="du-ap-current-password">Password Saat Ini</label>
                            <div class="du-ap-password-wrap">
                                <input
                                    id="du-ap-current-password"
                                    name="current_password"
                                    type="password"
                                    class="du-ap-input du-ap-input-password @error('current_password') du-ap-input-invalid @enderror"
                                    placeholder="Masukkan password saat ini"
                                    autocomplete="current-password"
                                    required
                                >
                                <button
                                    type="button"
                                    class="du-ap-password-toggle"
                                    data-ap-password-toggle="du-ap-current-password"
                                    aria-label="Tampilkan password"
                                    aria-pressed="false"
                                >
                                    <svg class="du-ap-eye-open" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <svg class="du-ap-eye-closed" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="m3 3 18 18"></path>
                                        <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
                                        <path d="M9.9 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a16.8 16.8 0 0 1-3.4 4.4"></path>
                                        <path d="M6.6 6.6A17 17 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.4-1"></path>
                                    </svg>
                                </button>
                            </div>
                            @error('current_password')
                                <p class="du-ap-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="du-ap-field-row">
                            <div class="du-ap-field">
                                <label class="du-ap-label" for="du-ap-new-password">Password Baru</label>
                                <div class="du-ap-password-wrap">
                                    <input
                                        id="du-ap-new-password"
                                        name="password"
                                        type="password"
                                        class="du-ap-input du-ap-input-password @error('password') du-ap-input-invalid @enderror"
                                        placeholder="Minimal 8 karakter"
                                        autocomplete="new-password"
                                        required
                                    >
                                    <button
                                        type="button"
                                        class="du-ap-password-toggle"
                                        data-ap-password-toggle="du-ap-new-password"
                                        aria-label="Tampilkan password"
                                        aria-pressed="false"
                                    >
                                        <svg class="du-ap-eye-open" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <svg class="du-ap-eye-closed" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="m3 3 18 18"></path>
                                            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
                                            <path d="M9.9 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a16.8 16.8 0 0 1-3.4 4.4"></path>
                                            <path d="M6.6 6.6A17 17 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.4-1"></path>
                                        </svg>
                                    </button>
                                </div>
                                <p class="du-ap-hint">Minimal 8 karakter.</p>
                                @error('password')
                                    <p class="du-ap-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="du-ap-field">
                                <label class="du-ap-label" for="du-ap-password-confirmation">Konfirmasi Password Baru</label>
                                <div class="du-ap-password-wrap">
                                    <input
                                        id="du-ap-password-confirmation"
                                        name="password_confirmation"
                                        type="password"
                                        class="du-ap-input du-ap-input-password @error('password_confirmation') du-ap-input-invalid @enderror"
                                        placeholder="Ulangi password baru"
                                        autocomplete="new-password"
                                        required
                                    >
                                    <button
                                        type="button"
                                        class="du-ap-password-toggle"
                                        data-ap-password-toggle="du-ap-password-confirmation"
                                        aria-label="Tampilkan password"
                                        aria-pressed="false"
                                    >
                                        <svg class="du-ap-eye-open" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <svg class="du-ap-eye-closed" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="m3 3 18 18"></path>
                                            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
                                            <path d="M9.9 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a16.8 16.8 0 0 1-3.4 4.4"></path>
                                            <path d="M6.6 6.6A17 17 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.4-1"></path>
                                        </svg>
                                    </button>
                                </div>
                                @error('password_confirmation')
                                    <p class="du-ap-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="du-ap-actions">
                            <button type="submit" class="du-ap-btn-primary">Perbarui Password</button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>
@endsection
