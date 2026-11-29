@extends('layouts.customer')

@section('title', 'Beranda & Katalog — Dapur Unda')

@push('styles')
    @vite('resources/css/app.css')
@endpush

@section('content')
    @include('components.customer.header')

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

            <x-customer.home.value-propositions />
            <x-customer.home.featured-categories :categories="$featuredCategories" />

            <h2 class="catalog-heading" id="katalog" data-home-reveal>Katalog</h2>

            <section class="catalog-tools" aria-label="Filter dan pencarian katalog" data-home-reveal>
                <div class="category-list" role="group" aria-label="Kategori produk">
                    <button class="category-button is-selected" type="button" data-category="all" aria-pressed="true">Semua Roti</button>
                    @foreach ($products->pluck('category')->filter()->unique()->values() as $category)
                        <button class="category-button" type="button" data-category="{{ Illuminate\Support\Str::slug($category) }}" aria-pressed="false">{{ $category }}</button>
                    @endforeach
                </div>

                <label class="search-field catalog-search">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                    <input type="search" placeholder="Cari nama roti..." aria-label="Cari nama roti" data-product-search>
                </label>
            </section>

            <section class="product-grid-viewport" aria-label="Katalog roti" tabindex="0" data-home-reveal>
                <div class="product-grid">
                @foreach ($products as $product)
                    <article
                        class="product-card"
                        data-product-card
                        data-category="{{ Illuminate\Support\Str::slug($product->category) }}"
                        data-product-name="{{ $product->name }}"
                        data-product-url="{{ route('products.show', ['slug' => $product->slug]) }}"
                    >
                        <div class="product-image">
                            @php
                                $imageUrl = $product->image
                                    ? (str_starts_with($product->image, 'products/')
                                        ? asset('storage/'.$product->image)
                                        : asset('images/homepage/'.$product->image))
                                    : asset('images/homepage/hero-rack.png');
                            @endphp
                            <img src="{{ $imageUrl }}" alt="{{ $product->name }}" loading="lazy">
                            <span class="stock-badge {{ $product->stock < 5 ? 'stock-low' : '' }}">
                                <span class="stock-dot"></span>
                                {{ $product->stock < 1 ? 'Stok habis' : ($product->stock < 5 ? 'Sisa ' : 'Stok ') . $product->stock . ' pcs' }}
                            </span>
                        </div>

                        <div class="product-info">
                            <div class="product-copy">
                                <p class="product-category">{{ $product->category }}</p>
                                <h2 class="product-name">{{ $product->name }}</h2>
                                <p class="product-description">{{ $product->description ?? 'Produk siap diambil di outlet.' }}</p>
                            </div>

                            <div class="product-price">
                                <span>Harga Satuan</span>
                                <strong>Rp {{ number_format($product->price, 0, ',', '.') }}</strong>
                            </div>

                            <div class="product-actions">
                                <a
                                    class="button button-secondary"
                                    href="{{ route('products.show', ['slug' => $product->slug]) }}"
                                    aria-label="Lihat detail {{ $product->name }}"
                                >
                                    Lihat Detail
                                </a>
                                <button
                                    class="button button-primary"
                                    type="button"
                                    data-cart-add
                                    data-product-slug="{{ $product->slug }}"
                                    data-product-name="{{ $product->name }}"
                                    data-product-quantity="1"
                                    aria-label="Tambah {{ $product->name }} ke keranjang"
                                >
                                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                                    Keranjang
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
                </div>
            </section>
            <p class="product-grid-hint" data-product-grid-hint hidden>
                Geser katalog ke samping untuk melihat produk lainnya
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"></path></svg>
            </p>
            <p class="empty-state" data-empty-state hidden>Tidak ada roti yang cocok dengan pencarian.</p>

            @if ($activeOrder)
                <x-customer.home.active-order :order="$activeOrder" />
            @endif

            <x-customer.home.testimonials :testimonials="$testimonials" />
            <x-customer.home.faq />
        </div>
    </main>

    @include('components.customer.footer')
@endsection
