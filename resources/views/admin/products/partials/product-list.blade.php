<section class="admin-product-table-panel" aria-labelledby="product-table-title">
    <div class="admin-table-heading">
        <div>
            <h2 id="product-table-title">Etalase Toko Saat Ini</h2>
            <p>Pembaruan nama, harga, dan stok tersimpan langsung ke katalog.</p>
        </div>
        <span>Menampilkan {{ $products->count() }} dari {{ $products->total() }} produk</span>
    </div>

    @if ($products->isEmpty())
        <div class="admin-empty-state">
            <h3>Produk tidak ditemukan</h3>
            <p>Coba ubah kata pencarian atau filter yang digunakan.</p>
        </div>
    @else
        <div class="admin-table-scroll">
            <table class="admin-product-table">
                <colgroup>
                    <col style="width: 32%;">
                    <col style="width: 15%;">
                    <col style="width: 15%;">
                    <col style="width: 12%;">
                    <col style="width: 15%;">
                    <col style="width: 11%;">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">Produk</th>
                        <th scope="col">Kategori</th>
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
                                    <img src="{{ $imageUrl }}" alt="" loading="lazy" decoding="async">
                                    <span>
                                        <strong>{{ $product->name }}</strong>
                                        <small>{{ $product->slug }}</small>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="admin-category-pill">{{ $product->category ?: 'Lainnya' }}</span>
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

        {{ $products->withQueryString()->links('vendor.pagination.dapur-unda', ['itemLabel' => 'produk']) }}
    @endif
</section>
