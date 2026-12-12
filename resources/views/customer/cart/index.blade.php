@extends('layouts.customer')

@section('title', 'Keranjang — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-cart.css') }}">
@endpush

@section('content')
    @include('components.customer.header')

    <main class="page-main cart-page-main">
        <div class="main-content">
            <nav class="cart-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}#katalog" class="cart-back-link">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Kembali ke Katalog</span>
                </a>
            </nav>

            <div class="cart-page-heading">
                <div>
                    <p class="cart-page-eyebrow">Pilihan Anda</p>
                    <h1>Keranjang</h1>
                </div>
            </div>

            <section class="cart-page" data-cart-page aria-label="Isi keranjang">
                <p class="cart-feedback" data-cart-status role="status" aria-live="polite" aria-atomic="true" hidden></p>

                <div class="cart-empty-state" data-cart-empty hidden>
                    <span class="cart-empty-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L22 8H6"></path>
                            <circle cx="10" cy="20" r="1"></circle>
                            <circle cx="18" cy="20" r="1"></circle>
                        </svg>
                    </span>
                    <h2>Keranjang Anda masih kosong</h2>
                    <p>Pilih roti dan kudapan favorit untuk mulai mengisi keranjang.</p>
                    <a class="button button-primary cart-return-button" href="{{ route('home') }}#katalog">Kembali ke
                        Katalog</a>
                </div>

                <div class="cart-layout" data-cart-content hidden>
                    <section class="cart-items-section" aria-label="Produk dalam keranjang">
                        <div class="cart-items" data-cart-items></div>
                    </section>

                    <aside class="cart-summary" aria-labelledby="cart-summary-title">
                        <h2 id="cart-summary-title">Ringkasan Belanja</h2>
                        <dl>
                            <div>
                                <dt>Jenis produk</dt>
                                <dd><span data-cart-type-count>0</span> produk</dd>
                            </div>
                            <div>
                                <dt>Total kuantitas</dt>
                                <dd><span data-cart-total-quantity>0</span> pcs</dd>
                            </div>
                            <div class="cart-total">
                                <dt>Total belanja</dt>
                                <dd data-cart-total-amount>Rp 0</dd>
                            </div>
                        </dl>
                        <button class="button button-primary cart-checkout-button" type="button" data-cart-checkout
                            data-checkout-url="{{ route('checkout.show') }}">
                            Checkout
                        </button>
                        <p class="cart-checkout-note">Pembayaran dan stok akan diverifikasi saat pesanan dibuat.</p>
                    </aside>
                </div>
            </section>
        </div>
    </main>

    @include('components.customer.footer')
@endsection