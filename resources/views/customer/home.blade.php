@extends('layouts.customer')

@section('title', 'Beranda & Katalog — Dapur Unda')

@push('styles')
    @vite('resources/css/app.css')
@endpush

@section('content')
    @include('components.customer.header')

    <main class="page-main">
        <div class="main-content">
            <section id="beranda" data-scroll-section="beranda" class="hero" aria-labelledby="hero-title">
                <div class="hero-copy">
                    <span class="hero-badge">Dipanggang Segar Setiap Hari • Pickup Outlet</span>
                    <h1 id="hero-title">Kehangatan Roti Segar<br><em>Siap Diambil di Outlet</em></h1>
                    <p>Seluruh sajian siap di etalase Dapur Unda hari ini. Nikmati kelembutan tekstur ragi alami tanpa masa tunggu, langsung dibungkus saat Anda tiba.</p>
                    <div class="hero-actions">
                        <a class="button button-primary hero-cta" href="#katalog">
                            Pesan Sekarang
                            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"></path></svg>
                        </a>
                        <a class="button button-secondary hero-cta" href="#cara-pesan">
                            Cara Pesan
                        </a>
                    </div>
                </div>

                <div class="hero-visual">
                    <img src="{{ asset('images/homepage/hero-rack.png') }}" alt="Aneka roti dan pastry di rak utama Dapur Unda" fetchpriority="high" decoding="async">
                </div>
            </section>

            <div class="du-ticker-strip" aria-label="Keunggulan Toko Dapur Unda">
                <div class="du-ticker-track">
                    <span>✦ Dipanggang Segar Setiap Hari</span>
                    <span>✦ 100% Bahan Premium Pilihan</span>
                    <span>✦ Bayar Praktis via QRIS, BRI VA &amp; Tunai</span>
                    <span>✦ Pesan Online, Siap Ambil di Toko</span>

                    <span aria-hidden="true">✦ Dipanggang Segar Setiap Hari</span>
                    <span aria-hidden="true">✦ 100% Bahan Premium Pilihan</span>
                    <span aria-hidden="true">✦ Bayar Praktis via QRIS, BRI VA &amp; Tunai</span>
                    <span aria-hidden="true">✦ Pesan Online, Siap Ambil di Toko</span>

                    <span aria-hidden="true">✦ Dipanggang Segar Setiap Hari</span>
                    <span aria-hidden="true">✦ 100% Bahan Premium Pilihan</span>
                    <span aria-hidden="true">✦ Bayar Praktis via QRIS, BRI VA &amp; Tunai</span>
                    <span aria-hidden="true">✦ Pesan Online, Siap Ambil di Toko</span>
                </div>
            </div>

            <x-customer.home.value-propositions />
            <x-customer.home.how-to-order />
            <x-customer.home.featured-categories :categories="$featuredCategories" />

            <section id="katalog" class="catalog-section" data-scroll-section="katalog" aria-labelledby="catalog-title">
            <div class="catalog-header du-reveal mb-6 flex flex-col gap-2 sm:mb-8">
                <p class="du-section-eyebrow">Katalog Menu</p>
                <h2 id="catalog-title" class="du-section-title catalog-heading font-serif text-2xl font-semibold tracking-tight sm:text-3xl">
                    Katalog
                </h2>
                <p class="du-section-subtitle max-w-2xl text-sm leading-6 sm:text-base">
                    Temukan beragam pilihan roti hangat, kue lembut, dan sajian favorit keluarga yang dipanggang segar setiap hari.
                </p>
            </div>

            <section class="catalog-tools" aria-label="Filter dan pencarian katalog" data-home-reveal>
                <div class="category-list" role="group" aria-label="Kategori produk">
                    <span class="category-tab-indicator" data-category-tab-indicator aria-hidden="true"></span>
                    <button class="category-button is-selected" type="button" data-category="all" aria-pressed="true">Semua</button>
                    @foreach ($products->pluck('category')->filter()->unique()->values() as $category)
                        <button class="category-button" type="button" data-category="{{ Illuminate\Support\Str::slug($category) }}" aria-pressed="false">{{ $category }}</button>
                    @endforeach
                </div>

                <label class="search-field catalog-search">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                    <input id="catalog-product-search" name="q" type="search" placeholder="Cari nama roti..." aria-label="Cari nama roti" data-product-search>
                </label>
            </section>

            <div class="catalog-carousel" data-catalog-carousel data-home-reveal>
                <button
                    type="button"
                    class="catalog-nav-button catalog-nav-button--prev"
                    data-catalog-prev
                    aria-label="Geser katalog ke kiri"
                    hidden
                >
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"></path></svg>
                </button>

                <section class="product-grid-viewport" aria-label="Katalog roti" tabindex="0">
                @php
                    $isAdminPreview = auth()->check() && auth()->user()->role === 'admin';
                @endphp
                <div class="product-grid">
                @foreach ($products as $product)
                    @php
                        $isOutOfStock = $product->stock <= 0;
                        $imageUrl = $product->image
                            ? (str_starts_with($product->image, 'products/')
                                ? asset('storage/'.$product->image)
                                : asset('images/homepage/'.$product->image))
                            : asset('images/homepage/hero-rack.png');
                        $stockState = $isOutOfStock
                            ? 'is-out'
                            : ($product->stock < 5 ? 'is-low' : 'is-available');
                        $stockLabel = $isOutOfStock
                            ? 'Stok Habis'
                            : ($product->stock < 5 ? 'Stok Terbatas (Sisa ' . $product->stock . ')' : 'Tersedia (' . $product->stock . ' pcs)');
                    @endphp
                    <article
                        @class(['product-card', 'du-reveal', 'du-product-card--out-of-stock' => $isOutOfStock])
                        data-product-card
                        data-category="{{ Illuminate\Support\Str::slug($product->category) }}"
                        data-product-name="{{ $product->name }}"
                        data-product-url="{{ route('products.show', ['slug' => $product->slug]) }}"
                    >
                        <div class="product-image">
                            <img src="{{ $imageUrl }}" alt="{{ $product->name }}" width="400" height="300" loading="lazy" decoding="async">
                            <div class="product-image-badges">
                                <span class="stock-badge {{ $stockState }}">
                                    <span class="stock-dot" aria-hidden="true"></span>
                                    {{ $stockLabel }}
                                </span>
                                @if ($product->category)
                                    <span class="product-category-badge">{{ $product->category }}</span>
                                @endif
                            </div>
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
                                @if ($isAdminPreview)
                                    <button
                                        class="button button-secondary is-disabled"
                                        type="button"
                                        disabled
                                        aria-label="Mode pratinjau admin untuk {{ $product->name }}"
                                    >
                                        Mode Pratinjau
                                    </button>
                                @else
                                    <button
                                        @class(['button', 'button-primary', 'is-disabled' => $isOutOfStock])
                                        type="button"
                                        @disabled($isOutOfStock)
                                        @if (! $isOutOfStock) data-cart-add @endif
                                        data-product-slug="{{ $product->slug }}"
                                        data-product-name="{{ $product->name }}"
                                        data-product-quantity="1"
                                        aria-label="{{ $isOutOfStock ? $product->name . ' stok habis' : 'Tambah ' . $product->name . ' ke keranjang' }}"
                                    >
                                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                                        {{ $isOutOfStock ? 'Stok Habis' : '+ Keranjang' }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
                </div>
                </section>

                <button
                    type="button"
                    class="catalog-nav-button catalog-nav-button--next"
                    data-catalog-next
                    aria-label="Geser katalog ke kanan"
                    hidden
                >
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"></path></svg>
                </button>
            </div>
            <p class="product-grid-hint" data-product-grid-hint hidden>
                Geser katalog ke samping untuk melihat produk lainnya
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"></path></svg>
            </p>
            <p class="empty-state" data-empty-state hidden>Tidak ada roti yang cocok dengan pencarian.</p>
            </section>

            @if ($activeOrder)
                <x-customer.home.active-order :order="$activeOrder" />
            @endif

            <x-customer.home.testimonials :testimonials="$testimonials" />
            <x-customer.home.faq />
        </div>
    </main>

    @include('components.customer.footer')
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const revealTargets = document.querySelectorAll('.du-reveal');
    if (revealTargets.length === 0) {
        return;
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion || !('IntersectionObserver' in window)) {
        revealTargets.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const revealObserver = new IntersectionObserver((entries, observer) => {
        let batchIndex = 0;

        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            const el = entry.target;
            const delayMs = (batchIndex % 4) * 70;
            batchIndex += 1;

            el.style.transitionDelay = delayMs + 'ms';
            el.classList.add('is-visible');

            window.setTimeout(() => {
                el.style.transitionDelay = '';
            }, delayMs + 600);

            observer.unobserve(el);
        });
    }, {
        threshold: 0.12,
    });

    revealTargets.forEach((el) => revealObserver.observe(el));
});
</script>
@endpush
