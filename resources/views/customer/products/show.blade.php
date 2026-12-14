@extends('layouts.customer')

@section('title', $product->name . ' — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-product.css') }}">
@endpush

@section('content')
    @include('components.customer.header')

    <main class="page-main product-detail-main">
        <div class="main-content">
            <div class="product-detail-top">
                <a href="{{ route('home') }}#katalog" class="product-back-link">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Kembali ke Katalog</span>
                </a>
            </div>

            <section class="product-detail-overview" aria-labelledby="product-title">
                <div class="product-detail-image">
                    @php
                        $imageUrl = $product->image
                            ? (str_starts_with($product->image, 'products/')
                                ? asset('storage/'.$product->image)
                                : asset('images/homepage/'.$product->image))
                            : asset('images/homepage/hero-rack.png');
                    @endphp
                    <img src="{{ $imageUrl }}" alt="{{ $product->name }}">
                </div>

                <div class="product-detail-summary">
                    <p class="product-category">{{ $product->category }}</p>
                    <h1 id="product-title">{{ $product->name }}</h1>

                    <p class="product-detail-price">
                        <span>Harga Satuan</span>
                        <strong>Rp {{ number_format($product->price, 0, ',', '.') }}</strong>
                    </p>

                    <p class="product-detail-description">{{ $product->description ?? 'Produk siap diambil di outlet.' }}</p>

                    <p class="product-detail-stock">
                        <span class="stock-dot" aria-hidden="true"></span>
                        <span>{{ $product->stock < 1 ? 'Stok produk sedang habis.' : ($product->stock < 5 ? 'Sisa ' : 'Stok ') . $product->stock . ' pcs' }}</span>
                    </p>

                    @php
                        $isAdminPreview = auth()->check() && auth()->user()->role === 'admin';
                    @endphp

                    @if ($isAdminPreview)
                        <div class="product-purchase-panel">
                            <p class="quantity-help">Mode pratinjau admin — pemesanan dinonaktifkan.</p>
                            <div class="product-purchase-controls">
                                <button
                                    class="button button-secondary product-add-button is-disabled"
                                    type="button"
                                    disabled
                                    aria-label="Mode pratinjau admin untuk {{ $product->name }}"
                                >
                                    Mode Pratinjau
                                </button>
                            </div>
                        </div>
                    @else
                        <div
                            class="product-purchase-panel"
                            data-product-purchase
                            data-stock-quantity="{{ $product->stock }}"
                            data-product-name="{{ $product->name }}"
                            data-product-slug="{{ $product->slug }}"
                        >
                            <label for="product-quantity">Jumlah produk</label>
                            <p class="quantity-help" id="quantity-help">
                                @if ($product->stock > 0)
                                    Pilih 1 hingga {{ $product->stock }} produk.
                                @else
                                    Stok produk sedang habis.
                                @endif
                            </p>

                            <div class="product-purchase-controls">
                                <div class="product-quantity-control" role="group" aria-label="Atur jumlah produk">
                                    <button
                                        class="product-quantity-button"
                                        type="button"
                                        data-quantity-decrease
                                        aria-label="Kurangi jumlah produk"
                                        @disabled($product->stock < 1)
                                    >−</button>
                                    <input
                                        id="product-quantity"
                                        type="text"
                                        name="quantity"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        autocomplete="off"
                                        value="1"
                                        role="spinbutton"
                                        aria-valuemin="1"
                                        aria-valuemax="{{ $product->stock }}"
                                        aria-valuenow="1"
                                        aria-describedby="quantity-help"
                                        data-product-quantity
                                        @disabled($product->stock < 1)
                                    >
                                    <button
                                        class="product-quantity-button"
                                        type="button"
                                        data-quantity-increase
                                        aria-label="Tambah jumlah produk"
                                        @disabled($product->stock < 1)
                                    >+</button>
                                </div>
                                <button
                                    class="button button-primary product-add-button"
                                    type="button"
                                    data-add-to-cart
                                    @disabled($product->stock < 1)
                                >
                                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                                    Keranjang
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            <section class="product-detail-information" aria-labelledby="product-information-title">
                <h2 id="product-information-title">Informasi Produk</h2>

                <div class="product-information-grid">
                    <article class="product-information-card">
                        <h3>Deskripsi Produk</h3>
                        <p>{{ $product->description ?? 'Informasi belum tersedia.' }}</p>
                    </article>

                    <article class="product-information-card">
                        <h3>Komposisi</h3>
                        @if ($product->composition)
                            <ul>
                                @foreach ($product->composition as $ingredient)
                                    <li>{{ $ingredient }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p>Informasi belum tersedia.</p>
                        @endif
                    </article>

                    <article class="product-information-card">
                        <h3>Informasi Nutrisi</h3>
                        @if ($product->nutrition)
                            <dl class="nutrition-list">
                                @foreach ($product->nutrition as $nutrient => $value)
                                    <div>
                                        <dt>{{ $nutrient }}</dt>
                                        <dd>{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @else
                            <p>Informasi belum tersedia.</p>
                        @endif
                    </article>

                    <article class="product-information-card">
                        <h3>Informasi Tambahan</h3>
                        <dl class="additional-information-list">
                            <div>
                                <dt>Penyimpanan</dt>
                                <dd>{{ $product->storage ?? 'Informasi belum tersedia.' }}</dd>
                            </div>
                            <div>
                                <dt>Masa konsumsi</dt>
                                <dd>{{ $product->shelf_life ?? 'Informasi belum tersedia.' }}</dd>
                            </div>
                            <div>
                                <dt>Saran penyajian</dt>
                                <dd>{{ $product->serving_suggestion ?? 'Informasi belum tersedia.' }}</dd>
                            </div>
                        </dl>
                    </article>
                </div>
            </section>
        </div>
    </main>

    @include('components.customer.footer')
@endsection

@push('scripts')
    <script src="{{ asset('js/customer-product.js') }}" defer></script>
@endpush
