@extends('layouts.customer')

@section('title', 'Profil Saya — Toko Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-profile.css') }}">
@endpush

@section('content')
    @include('components.customer.header')

    <main class="page-main du-profile-page">
        <div class="du-profile-shell">
            <header class="du-profile-header">
                <div>
                    <p class="du-profile-eyebrow">Akun Pelanggan</p>
                    <h1 class="du-profile-title">Profil Saya</h1>
                    <p class="du-profile-subtitle">
                        Kelola informasi kontak untuk kemudahan pengambilan pesanan di outlet serta perbarui kata sandi akun Anda secara berkala.
                    </p>
                </div>

                <div class="du-profile-badge">
                    <span class="du-profile-badge-dot" aria-hidden="true"></span>
                    <span>{{ $user->name }}</span>
                </div>
            </header>

            <div class="du-profile-grid">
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
                        <div class="du-profile-alert" role="status">
                            <svg class="du-profile-alert-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M20 6 9 17l-5-5"></path>
                            </svg>
                            <span>{{ session('profile_status') }}</span>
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
                                @if ($errors->has('email')) aria-invalid="true" aria-describedby="du-profile-email-error" @endif
                            >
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
                            <p class="du-profile-hint" id="du-profile-whatsapp-hint">Gunakan nomor Indonesia, misalnya 08, 628, atau +628.</p>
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
                        <div class="du-profile-alert" role="status">
                            <svg class="du-profile-alert-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M20 6 9 17l-5-5"></path>
                            </svg>
                            <span>{{ session('password_status') }}</span>
                        </div>
                    @endif

                    <form class="du-profile-form" method="POST" action="{{ route('customer.profile.password') }}">
                        @csrf
                        @method('PUT')

                        <div class="du-profile-field">
                            <label class="du-profile-label" for="du-profile-current-password">Password Saat Ini</label>
                            <input
                                id="du-profile-current-password"
                                name="current_password"
                                type="password"
                                class="du-profile-input @error('current_password') du-profile-input-invalid @enderror"
                                placeholder="Masukkan password saat ini"
                                autocomplete="current-password"
                                required
                                @if ($errors->has('current_password')) aria-invalid="true" aria-describedby="du-profile-current-password-error" @endif
                            >
                            @error('current_password')
                                <p class="du-profile-error" id="du-profile-current-password-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="du-profile-field">
                            <label class="du-profile-label" for="du-profile-new-password">Password Baru</label>
                            <input
                                id="du-profile-new-password"
                                name="password"
                                type="password"
                                class="du-profile-input @error('password') du-profile-input-invalid @enderror"
                                placeholder="Minimal 12 karakter"
                                autocomplete="new-password"
                                required
                                @if ($errors->has('password')) aria-invalid="true" aria-describedby="du-profile-password-hint du-profile-new-password-error" @else aria-describedby="du-profile-password-hint" @endif
                            >
                            <p class="du-profile-hint" id="du-profile-password-hint">Minimal 12 karakter, berisi huruf besar, huruf kecil, angka, dan simbol.</p>
                            @error('password')
                                <p class="du-profile-error" id="du-profile-new-password-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="du-profile-field">
                            <label class="du-profile-label" for="du-profile-password-confirmation">Konfirmasi Password Baru</label>
                            <input
                                id="du-profile-password-confirmation"
                                name="password_confirmation"
                                type="password"
                                class="du-profile-input @error('password_confirmation') du-profile-input-invalid @enderror"
                                placeholder="Ulangi password baru"
                                autocomplete="new-password"
                                required
                                @if ($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="du-profile-password-confirmation-error" @endif
                            >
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
    </main>

    @include('components.customer.footer')
@endsection
