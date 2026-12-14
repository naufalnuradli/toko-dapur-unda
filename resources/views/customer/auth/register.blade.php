@extends('layouts.customer')

@section('title', 'Daftar Customer — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-auth.css') }}">
@endpush

@section('content')
    @include('components.customer.header')

    <main class="page-main auth-page-main">
        <div class="main-content">
            <section class="auth-card" aria-labelledby="register-title">
                <div class="auth-brand-logo-wrap">
                    <a href="{{ route('home') }}" aria-label="Dapur Unda Artisanal Bakery, beranda">
                        <img
                            src="{{ asset('images/dapurunda.webp') }}"
                            alt="Dapur Unda Artisanal Bakery"
                            class="auth-brand-logo"
                        >
                    </a>
                </div>
                <h1 id="register-title">Buat Akun</h1>
                <p class="auth-introduction">Daftar untuk melanjutkan pengalaman berbelanja roti favorit Anda.</p>

                <form class="auth-form" method="POST" action="{{ route('register.store') }}">
                    @csrf

                    <div class="auth-field">
                        <label for="name">Nama lengkap</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            placeholder="Masukkan nama lengkap"
                            autocomplete="name"
                            maxlength="255"
                            required
                            @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif
                        >
                        @error('name')
                            <p class="auth-field-error" id="name-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <label for="email">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            placeholder="username@gmail.com"
                            autocomplete="email"
                            maxlength="255"
                            required
                            @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                        >
                        @error('email')
                            <p class="auth-field-error" id="email-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <label for="whatsapp">Nomor WhatsApp</label>
                        <input
                            id="whatsapp"
                            name="whatsapp"
                            type="tel"
                            value="{{ old('whatsapp') }}"
                            autocomplete="tel"
                            inputmode="tel"
                            placeholder="08xxxxxxxxxx"
                            maxlength="20"
                            required
                            @if ($errors->has('whatsapp')) aria-invalid="true" aria-describedby="whatsapp-hint whatsapp-error" @else aria-describedby="whatsapp-hint" @endif
                        >
                        <p class="auth-field-hint" id="whatsapp-hint">Gunakan nomor Indonesia, misalnya 08, 628, atau +628.</p>
                        @error('whatsapp')
                            <p class="auth-field-error" id="whatsapp-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <label for="password">Password</label>
                        <div class="auth-password-control">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Masukkan password"
                                autocomplete="new-password"
                                required
                                @if ($errors->has('password'))
                                    aria-invalid="true"
                                    aria-describedby="password-hint password-error"
                                @else
                                    aria-describedby="password-hint"
                                @endif
                            >
                            <button
                                class="auth-password-toggle"
                                type="button"
                                aria-label="Tampilkan password"
                                aria-controls="password"
                                aria-pressed="false"
                                data-visible="false"
                                data-password-toggle
                            >
                                <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                                    <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"></path>
                                    <circle cx="12" cy="12" r="2.5"></circle>
                                    <path class="password-eye-slash" d="m3 3 18 18"></path>
                                </svg>
                            </button>
                        </div>
                        <p class="auth-field-hint" id="password-hint">Minimal 12 karakter, dengan huruf besar-kecil, angka, dan simbol.</p>
                        @error('password')
                            <p class="auth-field-error" id="password-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <label for="password_confirmation">Konfirmasi password</label>
                        <div class="auth-password-control">
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                placeholder="Ulangi password"
                                autocomplete="new-password"
                                required
                                @if ($errors->has('password_confirmation'))
                                    aria-invalid="true"
                                    aria-describedby="password-confirmation-error"
                                @endif
                            >
                            <button
                                class="auth-password-toggle"
                                type="button"
                                aria-label="Tampilkan password"
                                aria-controls="password_confirmation"
                                aria-pressed="false"
                                data-visible="false"
                                data-password-toggle
                            >
                                <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                                    <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"></path>
                                    <circle cx="12" cy="12" r="2.5"></circle>
                                    <path class="password-eye-slash" d="m3 3 18 18"></path>
                                </svg>
                            </button>
                        </div>
                        @error('password_confirmation')
                            <p class="auth-field-error" id="password-confirmation-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button class="button button-primary auth-submit" type="submit">Daftar</button>
                </form>

                <p class="auth-switch">Sudah memiliki akun? <a href="{{ route('login') }}">Masuk</a></p>
            </section>
        </div>
    </main>

    @include('components.customer.footer')
@endsection

@push('scripts')
    <script src="{{ asset('js/customer-auth.js') }}" defer></script>
@endpush
