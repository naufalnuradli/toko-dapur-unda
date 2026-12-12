@extends('layouts.admin')

@section('title', 'Kelola Produk & Stok — Dapur Unda')

@push('scripts')
    <script src="{{ asset('js/admin-products.js') }}" defer></script>
@endpush

@section('content')
    <div class="admin-page-heading">
        <div>
            <h1>Manajemen Produk &amp; Ketersediaan Stok</h1>
            <p>Kelola katalog varian roti, harga satuan, dan pembaruan stok siap jual di etalase toko.</p>
        </div>
        <a class="admin-button admin-button-primary" href="{{ route('admin.products.create') }}">
            <span aria-hidden="true">＋</span> Tambah Varian Produk
        </a>
    </div>

    @if (session('status'))
        <p class="admin-alert admin-alert-success" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="admin-alert admin-alert-error" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="admin-summary-grid" aria-label="Ringkasan produk dan stok">
        <article class="admin-summary-card">
            <span>Total Varian</span>
            <strong>{{ number_format($totalVariants) }} <small>Produk</small></strong>
            <p>Jenis roti &amp; kue terdaftar di etalase</p>
            <span class="admin-summary-icon" aria-hidden="true">
                <svg class="admin-summary-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                    <polyline points="2 17 12 22 22 17"></polyline>
                    <polyline points="2 12 12 17 22 12"></polyline>
                </svg>
            </span>
        </article>
        <article class="admin-summary-card">
            <span>Total Stok Fisik</span>
            <strong>{{ number_format($totalStock) }} <small>Pcs</small></strong>
            <p>Akumulasi seluruh unit stok siap jual</p>
            <span class="admin-summary-icon" aria-hidden="true">
                <svg class="admin-summary-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M16.5 9.4 7.55 4.24"></path>
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                    <polyline points="3.29 7 12 12 20.71 7"></polyline>
                    <line x1="12" y1="22" x2="12" y2="12"></line>
                </svg>
            </span>
        </article>
        <article
            class="admin-summary-card admin-summary-card-interactive {{ $selectedStockStatus === 'low' ? 'is-active' : '' }}"
            role="button"
            tabindex="0"
            data-stock-filter-card="low"
            aria-pressed="{{ $selectedStockStatus === 'low' ? 'true' : 'false' }}"
        >
            <span>Stok Menipis (&lt; 5 Pcs)</span>
            <strong>{{ number_format($lowStockCount) }} <small>Produk</small></strong>
            <p>Varian mendekati batas stok minimum</p>
            <span class="admin-summary-icon is-warning" aria-hidden="true">
                <svg class="admin-summary-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </span>
        </article>
        <article
            class="admin-summary-card admin-summary-card-interactive {{ $selectedStockStatus === 'out' ? 'is-active' : '' }}"
            role="button"
            tabindex="0"
            data-stock-filter-card="out"
            aria-pressed="{{ $selectedStockStatus === 'out' ? 'true' : 'false' }}"
        >
            <span>Stok Habis (0 Pcs)</span>
            <strong>{{ number_format($outOfStockCount) }} <small>Produk</small></strong>
            <p>Varian kosong &amp; perlu segera restock</p>
            <span class="admin-summary-icon is-danger" aria-hidden="true">
                <svg class="admin-summary-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>
            </span>
        </article>
    </section>

    <nav class="admin-category-filters" aria-label="Filter kategori produk" data-products-tabs>
        <span class="admin-product-tab-indicator" data-products-tab-indicator aria-hidden="true"></span>
        @foreach ($categoryTabs as $tab)
            <a
                class="admin-filter-chip {{ $selectedCategory === $tab['category'] ? 'is-selected' : '' }}"
                href="{{ route('admin.products.index', array_filter([
                    'search' => $search,
                    'category' => $tab['category'],
                    'stock_status' => $selectedStockStatus,
                    'sort' => $selectedSort !== 'name_asc' ? $selectedSort : null,
                ], fn ($value) => $value !== null && $value !== '')) }}"
                data-product-tab
                data-category="{{ $tab['category'] ?? '' }}"
                @if ($selectedCategory === $tab['category']) aria-current="page" @endif
            >
                {{ $tab['label'] }}
                <span data-product-tab-count>{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </nav>

    <section class="admin-filter-panel" aria-label="Filter produk">
        <form class="admin-filter-form" method="GET" action="{{ route('admin.products.index') }}" data-products-filter-form>
            <input type="hidden" name="category" value="{{ $selectedCategory ?? '' }}" data-products-category-input>
            <div class="admin-product-search-group">
                <label class="admin-search-field admin-product-search-field">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        maxlength="100"
                        autocomplete="off"
                        placeholder="Cari nama, slug, atau kategori produk..."
                        aria-label="Cari nama, slug, atau kategori produk"
                        data-products-search-input
                    >
                    <button
                        type="button"
                        class="admin-product-search-clear {{ $search !== '' ? 'is-visible' : '' }}"
                        aria-label="Hapus pencarian"
                        title="Hapus pencarian"
                        data-products-search-clear
                    >
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"></path></svg>
                    </button>
                </label>
            </div>
            <div class="admin-product-filter-controls">
                <label class="admin-status-filter">
                    <span class="sr-only">Status Stok</span>
                    <select name="stock_status" aria-label="Filter status stok" data-products-stock-select>
                        <option value="">Semua Status</option>
                        <option value="available" @selected($selectedStockStatus === 'available')>Stok Aman</option>
                        <option value="low" @selected($selectedStockStatus === 'low')>Stok Menipis</option>
                        <option value="out" @selected($selectedStockStatus === 'out')>Stok Habis</option>
                    </select>
                </label>
                <label class="admin-status-filter">
                    <span class="sr-only">Urutan Produk</span>
                    <select name="sort" aria-label="Urutkan produk" data-products-sort-select>
                        <option value="name_asc" @selected($selectedSort === 'name_asc')>Urutkan: Nama (A–Z)</option>
                        <option value="stock_asc" @selected($selectedSort === 'stock_asc')>Stok Terendah</option>
                        <option value="stock_desc" @selected($selectedSort === 'stock_desc')>Stok Tertinggi</option>
                        <option value="price_asc" @selected($selectedSort === 'price_asc')>Harga Terendah</option>
                        <option value="price_desc" @selected($selectedSort === 'price_desc')>Harga Tertinggi</option>
                    </select>
                </label>
            </div>
        </form>
    </section>

    <div id="products-table-container" class="admin-products-table-container" data-products-table-container aria-live="polite">
        @include('admin.products.partials.product-list')
    </div>
@endsection
