@extends('layouts.customer')

@section('title', 'Beranda & Katalog — Dapur Unda')

@section('content')
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="{{ route('home') }}" aria-label="Dapur Unda, beranda">
                <span class="brand-name">Dapur Unda</span>
                <span class="brand-tagline">Artisanal Bakery</span>
            </a>

            <nav class="primary-nav" aria-label="Navigasi utama">
                <a class="nav-link is-active" href="{{ route('home') }}">Beranda &amp; Katalog</a>
                <a class="nav-link" href="#pesanan">Pesanan Saya</a>
                <a class="nav-link" href="#notifikasi">Notifikasi</a>
            </nav>

            <div class="header-actions">
                <label class="search-field header-search">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                    <input type="search" placeholder="Cari roti &amp; pastry..." aria-label="Cari roti dan pastry" data-product-search>
                </label>

                <a class="cart-button" href="#keranjang" aria-label="Keranjang, 3 produk">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                    <span class="cart-count">3</span>
                </a>

                <a class="profile-chip" href="#profil">
                    <span class="profile-avatar" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3"></circle><path d="M5.5 20a6.5 6.5 0 0 1 13 0"></path></svg>
                    </span>
                    <span class="profile-copy">
                        <span class="profile-name">Sarah Azzahra</span>
                        <span class="profile-role">Pelanggan</span>
                    </span>
                </a>
            </div>
        </div>
    </header>

    <main class="page-main">
        <div class="main-content">
            <section class="hero" aria-labelledby="hero-title">
                <div class="hero-copy">
                    <h1 id="hero-title">Kehangatan Roti Segar<br><em>Siap Diambil di Outlet</em></h1>
                    <p>Seluruh sajian siap di etalase Dapur Unda hari ini. Nikmati kelembutan tekstur ragi alami tanpa masa tunggu, langsung dibungkus saat Anda tiba.</p>
                    <a class="button button-primary hero-cta" href="#katalog">
                        Lihat Semua Roti di Rak
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"></path></svg>
                    </a>
                </div>

                <div class="hero-visual">
                    <img src="{{ asset('images/homepage/hero-rack.png') }}" alt="Aneka roti dan pastry di rak utama Dapur Unda" fetchpriority="high">
                    <div class="hero-caption">
                        <span class="caption-label">
                            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 10h18M5 10V6h14v4M5 10v9h14v-9M9 19v-5h6v5"></path></svg>
                            Pajangan Rak Utama Toko
                        </span>
                        <span class="availability">Tersedia Hari Ini</span>
                    </div>
                </div>
            </section>

            <section class="catalog-tools" id="katalog" aria-label="Filter dan pencarian katalog">
                <div class="category-list" role="group" aria-label="Kategori produk">
                    <button class="category-button is-selected" type="button" data-category="all" aria-pressed="true">Semua Roti</button>
                    <button class="category-button" type="button" data-category="roti-manis" aria-pressed="false">Roti Manis</button>
                    <button class="category-button" type="button" data-category="roti-bluder" aria-pressed="false">Roti Bluder</button>
                    <button class="category-button" type="button" data-category="roti-varian-lain" aria-pressed="false">Roti Varian Lain</button>
                    <button class="category-button" type="button" data-category="fudgy-brownies" aria-pressed="false">Fudgy Brownies</button>
                </div>

                <label class="search-field catalog-search">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                    <input type="search" placeholder="Cari nama roti..." aria-label="Cari nama roti" data-product-search>
                </label>
            </section>

            <section class="product-grid" aria-label="Katalog roti">
                @foreach ($products as $product)
                    <article class="product-card" data-product-card data-category="{{ $product['filter'] }}" data-product-name="{{ $product['name'] }}">
                        <div class="product-image">
                            <img src="{{ asset('images/homepage/' . $product['image']) }}" alt="{{ $product['name'] }}" loading="lazy">
                            <span class="stock-badge {{ str_starts_with($product['stock'], 'Sisa') ? 'stock-low' : '' }}">
                                <span class="stock-dot"></span>
                                {{ $product['stock'] }}
                            </span>
                        </div>

                        <div class="product-info">
                            <div class="product-copy">
                                <p class="product-category">{{ $product['category'] }}</p>
                                <h2 class="product-name">{{ $product['name'] }}</h2>
                                <p class="product-description">{{ $product['description'] }}</p>
                            </div>

                            <div class="product-price">
                                <span>Harga Satuan</span>
                                <strong>Rp {{ $product['price'] }}</strong>
                            </div>

                            <div class="product-actions">
                                <button class="button button-secondary" type="button">Lihat Detail</button>
                                <button class="button button-primary" type="button">
                                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                                    Keranjang
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
            <p class="empty-state" data-empty-state hidden>Tidak ada roti yang cocok dengan pencarian.</p>
        </div>
    </main>

    <footer class="site-footer">
        <div class="footer-content">
            <div class="footer-columns">
                <section class="footer-about">
                    <a class="footer-brand" href="{{ route('home') }}">Dapur Unda</a>
                    <p class="brand-tagline">Artisanal Bakery</p>
                    <p class="footer-description">Kudapan dan roti harian dengan adonan fermentasi alami, bahan pilihan tanpa pengawet. Tersedia hangat setiap hari untuk dinikmati bersama keluarga.</p>
                </section>

                <section class="footer-contact">
                    <h2>Outlet &amp; Jam Operasional</h2>
                    <div class="contact-address">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg>
                        <div>
                            <p>Jl. Raden Benggali no. 1 Perumahan Taman Sindang (eks pabrik es) kec. Sindang, Indramayu 45222</p>
                            <strong>Titik Pengambilan Pesanan</strong>
                        </div>
                    </div>
                    <p class="contact-line">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
                        Buka Setiap Hari: 07:00 – 20:00 WIB
                    </p>
                    <p class="contact-line">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M21 15a4 4 0 0 1-4 4H8l-5 2V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"></path></svg>
                        WhatsApp: +62 812-3456-7890
                    </p>
                </section>

                <section class="footer-payments">
                    <h2>Metode Pembayaran</h2>
                    <p>Didukung integrasi aman kasir dan gerbang transaksi otomatis:</p>
                    <div class="payment-list">
                        <span class="payment-pill"><svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><path d="M14 14h3v3h-3zm4 4h3v3h-3zm0-4h3"></path></svg>QRIS</span>
                        <span class="payment-pill"><svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18M7 15h3"></path></svg>Transfer Bank BRI</span>
                        <span class="payment-pill"><svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"></rect><circle cx="12" cy="12" r="3"></circle></svg>Tunai di Kasir</span>
                    </div>
                </section>
            </div>

            <div class="footer-bottom">
                <p>© 2026 Toko Dapur Unda. Seluruh hak cipta dilindungi.</p>
                <strong>Bakery Ordering System <span aria-hidden="true">•</span> Pickup Point</strong>
            </div>
        </div>
    </footer>
@endsection
