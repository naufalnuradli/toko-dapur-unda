@extends('layouts.admin')

@section('title', 'Kelola Produk & Stok — Dapur Unda')

@section('content')
    <div class="admin-page-heading">
        <div>
            <h1>Manajemen Produk &amp; Ketersediaan Stok</h1>
            <p>Kelola katalog varian roti, harga satuan, dan pembaruan stok siap jual di etalase toko.</p>
        </div>
        <a class="admin-button admin-button-primary" href="{{ route('admin.products.create') }}">
            <span aria-hidden="true">＋</span> Tambah Varian Roti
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
            <p>Semua produk di etalase</p>
            <span class="admin-summary-icon" aria-hidden="true">♧</span>
        </article>
        <article class="admin-summary-card">
            <span>Total Stok Fisik</span>
            <strong>{{ number_format($totalStock) }} <small>Pcs</small></strong>
            <p>Tersebar di rak kaca</p>
            <span class="admin-summary-icon" aria-hidden="true">▤</span>
        </article>
        <article class="admin-summary-card">
            <span>Stok Menipis (&lt; 5 Pcs)</span>
            <strong>{{ number_format($lowStockCount) }} <small>Produk</small></strong>
            <p>Perlu restock segera</p>
            <span class="admin-summary-icon is-warning" aria-hidden="true">⌑</span>
        </article>
        <article class="admin-summary-card">
            <span>Stok Habis (0 Pcs)</span>
            <strong>{{ number_format($outOfStockCount) }} <small>Produk</small></strong>
            <p>Etalase terpenuhi</p>
            <span class="admin-summary-icon" aria-hidden="true">✓</span>
        </article>
    </section>

    <section class="admin-filter-panel" aria-label="Filter produk">
        <nav class="admin-category-filters" aria-label="Filter kategori produk">
            <a
                class="admin-filter-chip {{ $selectedCategory === null ? 'is-selected' : '' }}"
                href="{{ route('admin.products.index', array_filter(['search' => $search, 'stock_status' => $selectedStockStatus])) }}"
                @if ($selectedCategory === null) aria-current="page" @endif
            >Semua</a>
            @foreach ($categoryOptions as $categoryOption)
                <a
                    class="admin-filter-chip {{ $selectedCategory === $categoryOption ? 'is-selected' : '' }}"
                    href="{{ route('admin.products.index', array_filter(['search' => $search, 'category' => $categoryOption, 'stock_status' => $selectedStockStatus])) }}"
                    @if ($selectedCategory === $categoryOption) aria-current="page" @endif
                >{{ $categoryOption }}</a>
            @endforeach
        </nav>

        <form class="admin-filter-form" method="GET" action="{{ route('admin.products.index') }}">
            <label class="admin-search-field">
                <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau slug produk..." aria-label="Cari nama atau slug produk">
            </label>
            @if ($selectedCategory)
                <input type="hidden" name="category" value="{{ $selectedCategory }}">
            @endif
            <label class="admin-status-filter">
                <span>Status Stok</span>
                <select name="stock_status" aria-label="Filter status stok">
                    <option value="">Semua Status</option>
                    <option value="available" @selected($selectedStockStatus === 'available')>Tersedia di Rak</option>
                    <option value="low" @selected($selectedStockStatus === 'low')>Sisa Menipis</option>
                    <option value="out" @selected($selectedStockStatus === 'out')>Stok Habis</option>
                </select>
            </label>
            <button class="admin-button admin-button-muted" type="submit">Terapkan Filter</button>
        </form>
    </section>

    <section class="admin-product-table-panel" aria-labelledby="product-table-title">
        <div class="admin-table-heading">
            <div>
                <h2 id="product-table-title">Etalase Toko Saat Ini</h2>
                <p>Pembaruan nama, harga, dan stok tersimpan langsung ke katalog.</p>
            </div>
            <span>{{ $products->total() }} produk</span>
        </div>

        @if ($products->isEmpty())
            <div class="admin-empty-state">
                <h3>Produk tidak ditemukan</h3>
                <p>Coba ubah kata pencarian atau filter yang digunakan.</p>
            </div>
        @else
            <div class="admin-table-scroll">
                <table class="admin-product-table">
                    <thead>
                        <tr>
                            <th scope="col">Foto &amp; Nama Produk</th>
                            <th scope="col">Harga Satuan</th>
                            <th scope="col">Stok Etalase</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            @php
                                $imageUrl = $product->image
                                    ? (str_starts_with($product->image, 'products/')
                                        ? asset('storage/'.$product->image)
                                        : asset('images/homepage/'.$product->image))
                                    : asset('images/homepage/hero-rack.png');
                            @endphp
                            <tr>
                                <td>
                                    <div class="admin-product-identity">
                                        <img src="{{ $imageUrl }}" alt="" loading="lazy">
                                        <span>
                                            <strong>{{ $product->name }}</strong>
                                            <small>{{ $product->category }}</small>
                                        </span>
                                    </div>
                                </td>
                                <td class="admin-product-price">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                                <td class="admin-product-stock">{{ number_format($product->stock) }} <small>pcs</small></td>
                                <td>
                                    @if ($product->stock === 0)
                                        <span class="admin-stock-badge is-out">STOK HABIS</span>
                                    @elseif ($product->stock < 5)
                                        <span class="admin-stock-badge is-low">SISA MENIPIS</span>
                                    @else
                                        <span class="admin-stock-badge is-available">TERSEDIA DI RAK</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="admin-row-actions">
                                        <a class="admin-icon-button" href="{{ route('admin.products.edit', $product) }}" aria-label="Ubah {{ $product->name }}" title="Ubah produk">
                                            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m14 6 4 4M4 20l4-.8L19.5 7.7a2.1 2.1 0 0 0-3-3L5 16.2 4 20Z"></path></svg>
                                        </a>
                                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm-delete="{{ $product->name }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="admin-icon-button is-danger" type="submit" aria-label="Hapus {{ $product->name }}" title="Hapus produk">
                                                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 7h16m-10 4v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"></path></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination">
                <p>Menampilkan {{ $products->firstItem() }}–{{ $products->lastItem() }} dari {{ $products->total() }} produk</p>
                {{ $products->links() }}
            </div>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-confirm-delete]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(`Hapus produk "${form.dataset.confirmDelete}"?`)) {
                    event.preventDefault();
                }
            });
        });
    </script>
@endpush
