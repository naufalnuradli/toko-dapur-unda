@extends('layouts.customer')

@section('title', 'Reset Password — Toko Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-auth.css') }}">
@endpush

@section('content')
    @include('components.customer.header')

    <main class="page-main auth-page-main">
        <div class="main-content">
            <section class="auth-card" aria-labelledby="reset-password-title">
                <a class="auth-back-link" href="{{ route('login') }}">
                    <span aria-hidden="true">&larr;</span>
                    <span>Kembali ke Halaman Login</span>
                </a>

                <div class="auth-brand-logo-wrap">
                    <a href="{{ route('home') }}" aria-label="Dapur Unda Artisanal Bakery, beranda">
                        <img
                            src="{{ asset('images/dapurunda.webp') }}"
                            alt="Dapur Unda Artisanal Bakery"
                            class="auth-brand-logo"
                        >
                    </a>
                </div>

                <h1 id="reset-password-title">Reset Password</h1>
                <p class="auth-introduction">
                    Buat password baru yang kuat untuk mengamankan kembali akun Toko Dapur Unda Anda.
                </p>

                <form class="auth-form" method="POST" action="{{ route('password.update') }}">
                    @csrf

                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="auth-field">
                        <label for="email">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email', $email) }}"
                            placeholder="username@gmail.com"
                            autocomplete="email"
                            maxlength="255"
                            required
                            @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                        >
                        @error('email')
                            <p class="auth-field-error" id="email-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <label for="password">Password Baru</label>
                        <div class="auth-password-control">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Masukkan password baru"
                                autocomplete="new-password"
                                minlength="8"
                                required
                                autofocus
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
                        <p class="auth-field-hint" id="password-hint">Minimal 8 karakter untuk menjaga keamanan akun Anda.</p>
                        @error('password')
                            <p class="auth-field-error" id="password-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <label for="password_confirmation">Konfirmasi Password Baru</label>
                        <div class="auth-password-control">
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                placeholder="Ulangi password baru"
                                autocomplete="new-password"
                                minlength="8"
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
                            <p class="auth-field-error" id="password-confirmation-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button class="button button-primary auth-submit" type="submit">
                        Simpan Password Baru
                    </button>
                </form>
            </section>
        </div>
    </main>

    @include('components.customer.footer')
@endsection

@push('scripts')
    <script src="{{ asset('js/customer-auth.js') }}" defer></script>
@endpush
