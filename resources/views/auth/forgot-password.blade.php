@extends('layouts.customer')

@section('title', 'Lupa Password — Toko Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-auth.css') }}">
@endpush

@section('content')
    @include('components.customer.header')

    <main class="page-main auth-page-main">
        <div class="main-content">
            <section class="auth-card" aria-labelledby="forgot-password-title">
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

                <h1 id="forgot-password-title">Lupa Password</h1>
                <p class="auth-introduction">
                    Masukkan alamat Gmail yang terdaftar pada akun Toko Dapur Unda Anda. Kami akan mengirimkan tautan
                    untuk mengatur ulang password Anda.
                </p>

                @if (session('status'))
                    <p class="auth-status auth-status--success" role="status">{{ session('status') }}</p>
                @endif

                <form class="auth-form" method="POST" action="{{ route('password.email') }}">
                    @csrf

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
                            autofocus
                            @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                        >
                        @error('email')
                            <p class="auth-field-error" id="email-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button class="button button-primary auth-submit" type="submit">
                        Kirim Tautan Reset Password
                    </button>
                </form>
            </section>
        </div>
    </main>

    @include('components.customer.footer')
@endsection
