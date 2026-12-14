@extends('layouts.customer')

@section('title', 'Login — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-auth.css') }}">
@endpush

@section('content')
    @include('components.customer.header')

    <main class="page-main auth-page-main">
        <div class="main-content">
            <section class="auth-card" aria-labelledby="login-title">
                <div class="auth-brand-logo-wrap">
                    <a href="{{ route('home') }}" aria-label="Dapur Unda Artisanal Bakery, beranda">
                        <img
                            src="{{ asset('images/dapurunda.webp') }}"
                            alt="Dapur Unda Artisanal Bakery"
                            class="auth-brand-logo"
                        >
                    </a>
                </div>
                <h1 id="login-title">Login</h1>
                <p class="auth-introduction">Masuk untuk melanjutkan pengalaman berbelanja di Dapur Unda.</p>

                @if (session('status'))
                    <p class="auth-status" role="status">{{ session('status') }}</p>
                @endif

                <form class="auth-form" method="POST" action="{{ route('login.store') }}">
                    @csrf

                    <div class="auth-field">
                        <label for="email">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            placeholder="username@gmail.com"
                            autocomplete="username"
                            maxlength="255"
                            required
                            @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                        >
                        @error('email')
                            <p class="auth-field-error" id="email-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <div class="auth-field-header">
                            <label for="password">Password</label>
                            <a class="auth-forgot-link" href="{{ route('password.request') }}">Lupa Password?</a>
                        </div>
                        <div class="auth-password-control">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                                @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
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
                        @error('password')
                            <p class="auth-field-error" id="password-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button class="button button-primary auth-submit" type="submit">Masuk</button>
                </form>

                <p class="auth-switch">Belum memiliki akun? <a href="{{ route('register') }}">Daftar</a></p>
            </section>
        </div>
    </main>

    @include('components.customer.footer')
@endsection

@push('scripts')
    <script src="{{ asset('js/customer-auth.js') }}" defer></script>
@endpush
