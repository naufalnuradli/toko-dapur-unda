@extends('layouts.admin')

@section('title', ($product ? 'Ubah Produk' : 'Tambah Produk').' — Dapur Unda')

@section('content')
    <div class="admin-page-heading">
        <div>
            <p class="admin-eyebrow">Kelola Produk &amp; Stok</p>
            <h1>{{ $product ? 'Ubah Informasi Produk' : 'Tambah Varian Produk' }}</h1>
            <p>Lengkapi informasi produk agar katalog dan stok toko selalu akurat.</p>
        </div>
        <a class="admin-button admin-button-muted" href="{{ route('admin.products.index') }}">← Kembali ke Produk</a>
    </div>

    <section class="admin-product-form-panel">
        <form
            class="admin-product-form"
            method="POST"
            action="{{ $product ? route('admin.products.update', $product) : route('admin.products.store') }}"
            enctype="multipart/form-data"
        >
            @csrf
            @if ($product)
                @method('PUT')
            @endif

            <div class="admin-form-grid">
                <div class="admin-form-field admin-form-field-wide">
                    <label for="name">Nama produk</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $product?->name) }}" maxlength="255" required autocomplete="off">
                    @error('name') <p class="admin-field-error">{{ $message }}</p> @enderror
                    <small>Slug produk dibuat otomatis dari nama dan dijaga tetap unik.</small>
                </div>

                <div class="admin-form-field">
                    <label for="price">Harga satuan (Rupiah)</label>
                    <div class="admin-input-prefix">
                        <span>Rp</span>
                        <input id="price" name="price" type="number" value="{{ old('price', $product?->price) }}" min="1" step="1" inputmode="numeric" required>
                    </div>
                    @error('price') <p class="admin-field-error">{{ $message }}</p> @enderror
                    <small>Masukkan angka rupiah bulat, tanpa titik atau desimal.</small>
                </div>

                <div class="admin-form-field">
                    <label for="stock">Stok etalase (pcs)</label>
                    <input id="stock" name="stock" type="number" value="{{ old('stock', $product?->stock ?? 0) }}" min="0" max="4294967295" step="1" inputmode="numeric" required>
                    @error('stock') <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>

                <div class="admin-form-field admin-form-field-wide">
                    <label for="category">Kategori</label>
                    <input id="category" name="category" type="text" value="{{ old('category', $product?->category ?? 'Lainnya') }}" list="product-categories" maxlength="100" required>
                    <datalist id="product-categories">
                        @foreach ($categoryOptions as $categoryOption)
                            <option value="{{ $categoryOption }}">
                        @endforeach
                        <option value="Lainnya">
                    </datalist>
                    @error('category') <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>

                <div class="admin-form-field admin-form-field-wide">
                    <label for="image">Foto produk <span>(opsional)</span></label>
                    <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    @error('image') <p class="admin-field-error">{{ $message }}</p> @enderror
                    <small>JPG, PNG, atau WebP; ukuran maksimal 2 MB dan dimensi maksimal 4000 × 4000 piksel.</small>
                    @if ($product?->image)
                        @php
                            $currentImageUrl = str_starts_with($product->image, 'products/')
                                ? asset('storage/'.$product->image)
                                : asset('images/homepage/'.$product->image);
                        @endphp
                        <div class="admin-current-image">
                            <img src="{{ $currentImageUrl }}" alt="Foto saat ini: {{ $product->name }}">
                            <span>Foto saat ini akan dipertahankan jika tidak memilih file baru.</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="admin-form-actions">
                <a class="admin-button admin-button-muted" href="{{ route('admin.products.index') }}">Batal</a>
                <button class="admin-button admin-button-primary" type="submit">{{ $product ? 'Simpan Perubahan' : 'Simpan Produk' }}</button>
            </div>
        </form>
    </section>
@endsection
