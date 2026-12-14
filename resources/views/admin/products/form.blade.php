@extends('layouts.admin')

@section('title', ($product ? 'Ubah Produk' : 'Tambah Produk').' — Dapur Unda')

@push('scripts')
    <script src="{{ asset('js/admin-products.js') }}" defer></script>
@endpush

@php
    $selectedCategory = old('category', $product?->category ?? '');
    $isNewCategoryMode = $selectedCategory === '__new__';
    $availableCategories = $categoryOptions;
    if ($product?->category && ! $availableCategories->contains($product->category)) {
        $availableCategories = $availableCategories->push($product->category)->sort()->values();
    }

    $compositionText = is_array($product?->composition)
        ? implode("\n", $product->composition)
        : (is_string($product?->composition) ? $product->composition : '');

    $nutritionText = is_array($product?->nutrition)
        ? collect($product->nutrition)
            ->map(fn ($value, $key): string => is_string($key) ? "{$key}: {$value}" : (string) $value)
            ->implode("\n")
        : (is_string($product?->nutrition) ? $product->nutrition : '');
@endphp

@section('content')
    <div class="admin-page-heading">
        <div>
            <p class="admin-eyebrow">Kelola Produk &amp; Stok</p>
            <h1>{{ $product ? 'Ubah Informasi Produk' : 'Tambah Varian Produk' }}</h1>
            <p>Lengkapi informasi produk agar katalog dan stok toko selalu akurat.</p>
        </div>
        <a class="admin-product-back-btn" href="{{ route('admin.products.index') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M19 12H5"></path>
                <path d="m12 19-7-7 7-7"></path>
            </svg>
            <span>Kembali ke Produk</span>
        </a>
    </div>

    <section class="admin-product-form-panel">
        <div class="admin-product-form-header">
            <h2>{{ $product ? 'Detail Perubahan Varian' : 'Informasi Varian Produk' }}</h2>
            <p>Isi nama, harga, stok, kategori, serta foto produk siap jual untuk ditampilkan di etalase.</p>
        </div>

        <form
            class="admin-product-form"
            method="POST"
            action="{{ $product ? route('admin.products.update', $product) : route('admin.products.store') }}"
            enctype="multipart/form-data"
            data-product-form
        >
            @csrf
            @if ($product)
                @method('PUT')
            @endif

            <div class="admin-form-grid">
                <div class="admin-form-field admin-form-field-wide">
                    <label for="name">Nama produk</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $product?->name) }}" maxlength="255" placeholder="Contoh: Roti Sobek Cokelat Keju" required autocomplete="off">
                    @error('name') <p class="admin-field-error">{{ $message }}</p> @enderror
                    <small>Slug produk dibuat otomatis dari nama dan dijaga tetap unik.</small>
                </div>

                <div class="admin-form-field">
                    <label for="price">Harga satuan (Rupiah)</label>
                    <div class="admin-input-prefix">
                        <span>Rp</span>
                        <input id="price" name="price" type="number" value="{{ old('price', $product?->price) }}" min="1" step="1" inputmode="numeric" placeholder="15000" required>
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
                    <label for="category">Kategori produk</label>
                    <select id="category" name="category" required data-product-category-select>
                        <option value="">-- Pilih Kategori Produk --</option>
                        @foreach ($availableCategories as $categoryOption)
                            <option value="{{ $categoryOption }}" @selected($selectedCategory === $categoryOption)>{{ $categoryOption }}</option>
                        @endforeach
                        <option value="__new__" @selected($isNewCategoryMode)>+ Tambah Kategori Baru...</option>
                    </select>
                    @error('category') <p class="admin-field-error">{{ $message }}</p> @enderror

                    <div class="admin-new-category-wrap {{ $isNewCategoryMode ? 'is-open' : '' }}" data-product-new-category-wrap>
                        <div class="admin-new-category-inner">
                            <label for="new_category">Nama kategori baru</label>
                            <input
                                id="new_category"
                                name="new_category"
                                type="text"
                                value="{{ old('new_category') }}"
                                maxlength="100"
                                placeholder="Contoh: Roti Manis, Kue Kering, Minuman..."
                                autocomplete="off"
                                @if ($isNewCategoryMode) required @endif
                                data-product-new-category-input
                            >
                            @error('new_category') <p class="admin-field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="admin-form-field admin-form-field-wide">
                    <label for="image">Foto produk <span>(opsional)</span></label>
                    <input
                        id="image"
                        name="image"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        class="admin-upload-input"
                        data-product-image-input
                    >

                    <div class="admin-upload-dropzone" data-product-dropzone tabindex="0" role="button" aria-label="Pilih atau seret foto produk">
                        <div class="admin-upload-empty" data-product-upload-empty>
                            <span class="admin-upload-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"></path>
                                    <circle cx="12" cy="13" r="3"></circle>
                                </svg>
                            </span>
                            <div class="admin-upload-copy">
                                <strong>Klik untuk memilih foto atau seret gambar ke sini</strong>
                                <span>JPG, PNG, WEBP • Maks. 2MB • Maks. 4000 × 4000 px</span>
                            </div>
                            <span class="admin-upload-trigger-btn">Pilih Foto Produk</span>
                        </div>

                        <div class="admin-upload-preview" data-product-upload-preview hidden>
                            <img src="" alt="Pratinjau foto produk" class="admin-upload-preview-thumb" loading="lazy" decoding="async" data-product-preview-img>
                            <div class="admin-upload-preview-meta">
                                <strong data-product-preview-name>foto-produk.jpg</strong>
                                <span data-product-preview-size>0 KB</span>
                                <div class="admin-upload-preview-actions">
                                    <button type="button" class="admin-upload-action-btn" data-product-change-image>Ganti Foto</button>
                                    <button type="button" class="admin-upload-action-btn is-danger" data-product-remove-image>Hapus</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p class="admin-field-error" data-product-upload-error hidden></p>
                    @error('image') <p class="admin-field-error">{{ $message }}</p> @enderror

                    @if ($product?->image)
                        @php
                            $currentImageUrl = str_starts_with($product->image, 'products/')
                                ? asset('storage/'.$product->image)
                                : asset('images/homepage/'.$product->image);
                        @endphp
                        <div class="admin-current-image">
                            <img src="{{ $currentImageUrl }}" alt="Foto saat ini: {{ $product->name }}" loading="lazy" decoding="async">
                            <span>Foto saat ini akan dipertahankan jika tidak memilih file baru.</span>
                        </div>
                    @endif
                </div>

                <div class="admin-form-field-wide admin-form-section-divider">
                    <h3>Informasi &amp; Detail Produk <span>(Opsional)</span></h3>
                    <p>Informasi ini ditampilkan pada halaman detail produk pelanggan. Kosongkan jika belum tersedia.</p>
                </div>

                <div class="admin-form-field admin-form-field-wide">
                    <label for="description">Deskripsi Produk</label>
                    <textarea id="description" name="description" rows="3" placeholder="Jelaskan cita rasa, tekstur, atau keunggulan produk...">{{ old('description', $product?->description) }}</textarea>
                    @error('description') <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>

                <div class="admin-form-field">
                    <label for="composition">Komposisi</label>
                    <textarea id="composition" name="composition" rows="4" placeholder="Tepung terigu protein tinggi&#10;Mentega&#10;Gula pasir">{{ old('composition', $compositionText) }}</textarea>
                    @error('composition') <p class="admin-field-error">{{ $message }}</p> @enderror
                    <small>Tulis satu bahan per baris.</small>
                </div>

                <div class="admin-form-field">
                    <label for="nutrition">Informasi Nutrisi</label>
                    <textarea id="nutrition" name="nutrition" rows="4" placeholder="Takaran saji: 1 buah (±85 g)&#10;Estimasi energi: ±250 kkal">{{ old('nutrition', $nutritionText) }}</textarea>
                    @error('nutrition') <p class="admin-field-error">{{ $message }}</p> @enderror
                    <small>Format: Label: Nilai (satu per baris), contoh: Estimasi energi: ±250 kkal.</small>
                </div>

                <div class="admin-form-field">
                    <label for="storage">Penyimpanan</label>
                    <textarea id="storage" name="storage" rows="2" placeholder="Contoh: Simpan dalam wadah kedap udara di suhu ruang yang sejuk...">{{ old('storage', $product?->storage) }}</textarea>
                    @error('storage') <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>

                <div class="admin-form-field">
                    <label for="shelf_life">Masa Konsumsi</label>
                    <textarea id="shelf_life" name="shelf_life" rows="2" maxlength="255" placeholder="Contoh: 2–3 hari pada suhu ruang">{{ old('shelf_life', $product?->shelf_life) }}</textarea>
                    @error('shelf_life') <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>

                <div class="admin-form-field admin-form-field-wide">
                    <label for="serving_suggestion">Saran Penyajian</label>
                    <textarea id="serving_suggestion" name="serving_suggestion" rows="2" placeholder="Contoh: Nikmati langsung selagi empuk atau hangatkan sebentar...">{{ old('serving_suggestion', $product?->serving_suggestion) }}</textarea>
                    @error('serving_suggestion') <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="admin-form-actions">
                <a class="admin-button admin-button-muted" href="{{ route('admin.products.index') }}">Batal</a>
                <button class="admin-button admin-button-primary" type="submit">{{ $product ? 'Simpan Perubahan' : 'Simpan Produk' }}</button>
            </div>
        </form>
    </section>
@endsection
