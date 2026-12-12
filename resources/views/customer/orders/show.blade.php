@extends('layouts.customer')

@section('title', "Detail Pesanan #{$order->id} — Toko Dapur Unda")

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    @vite('resources/css/app.css')
    <link rel="stylesheet" href="{{ asset('css/customer-orders.css') }}">
@endpush

@section('content')
    @include('components.customer.header')

    @php
        $productsById = $products->keyBy('id');
        $productsByName = $products->keyBy('name');

        $methodRaw = strtolower((string) $order->payment_method);
        $isCash = in_array($methodRaw, ['cash', 'tunai', 'cod', 'tunai_di_toko'], true);
        $methodLabel = match (true) {
            $isCash => 'Tunai di Toko',
            $methodRaw === 'qris' => 'QRIS',
            $methodRaw === 'bri_va' => 'BRI Virtual Account',
            filled($order->payment_method) => ucfirst((string) $order->payment_method),
            default => '-',
        };

        $isPaid = $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PAID;
        $paymentStatusLabel = match (true) {
            $isPaid => 'Lunas',
            $isCash => 'Belum Lunas (Tunai di Toko)',
            $order->payment_status === \App\Models\Order::PAYMENT_STATUS_EXPIRED => 'Kadaluarsa',
            $order->payment_status === \App\Models\Order::PAYMENT_STATUS_FAILED => 'Gagal',
            $order->payment_status === \App\Models\Order::PAYMENT_STATUS_REFUNDED => 'Dikembalikan',
            default => 'Belum Lunas',
        };

        $resolveProductThumb = static function ($item) use ($productsById, $productsByName): ?string {
            $product = $item->product ?? null;
            if (!$product && isset($item->product_id) && $productsById->has($item->product_id)) {
                $product = $productsById->get($item->product_id);
            } elseif (!$product && $productsByName->has($item->product_name)) {
                $product = $productsByName->get($item->product_name);
            }

            $rawPath = $item->product_image
                ?? $product?->image_url
                ?? $product?->image
                ?? $product?->photo
                ?? null;

            if (!filled($rawPath)) {
                return null;
            }

            $rawPathString = (string) $rawPath;
            if (
                str_starts_with($rawPathString, 'http://')
                || str_starts_with($rawPathString, 'https://')
                || str_starts_with($rawPathString, '/')
            ) {
                return $rawPathString;
            }

            if (str_starts_with($rawPathString, 'products/')) {
                return asset('storage/' . ltrim($rawPathString, '/'));
            }

            return asset('images/homepage/' . ltrim($rawPathString, '/'));
        };

        $verificationCode = substr(str_pad((string) $order->id, 4, '0', STR_PAD_LEFT), -4);
        $createdAtWib = $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB';
        $createdTimeOnly = $order->created_at->timezone('Asia/Jakarta')->translatedFormat('H:i') . ' WIB';
        $updatedAtWib = $order->updated_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB';
        $updatedTimeOnly = $order->updated_at->timezone('Asia/Jakarta')->translatedFormat('H:i') . ' WIB';

        $storeAddress = 'Jl. Raden Benggali no. 1 Perumahan Taman Sindang (eks pabrik es) kec. Sindang, Indramayu 45222';

        $stepperItems = [
            1 => [
                'title' => '1. Pesanan Masuk',
                'desc' => 'Pesanan diterima sistem dan masuk antrean outlet',
                'caption' => "{$createdTimeOnly} • Sukses",
            ],
            2 => [
                'title' => '2. Dikemas',
                'desc' => 'Roti Anda disiapkan dan dikemas sesuai pesanan',
                'caption' => 'Rapi & Tersegel',
            ],
            3 => [
                'title' => '3. Siap Diambil',
                'desc' => 'Pesanan tersedia di konter pickup outlet',
                'caption' => 'Siap di Konter',
            ],
            4 => [
                'title' => '4. Selesai',
                'desc' => 'Pesanan telah selesai dan sudah diambil',
                'caption' => "{$updatedTimeOnly} • Selesai",
            ],
        ];

        $activityLogs = [
            [
                'title' => 'Pesanan Selesai & Diambil',
                'time' => $updatedAtWib,
                'desc' => "Pesanan #{$order->id} (kode DU-{$verificationCode}) telah diserahkan di outlet dan berstatus selesai.",
                'latest' => true,
            ],
            [
                'title' => 'Paket Roti Telah Siap di Konter',
                'time' => 'Selesai',
                'desc' => "Pesanan Anda telah dimasukkan ke kantong berlabel nomor #{$verificationCode} oleh Staf Outlet.",
                'latest' => false,
            ],
            [
                'title' => 'Pengemasan Pesanan Diproses',
                'time' => $createdTimeOnly,
                'desc' => 'Staf Toko Dapur Unda menyiapkan dan mengemas roti pilihan Anda dengan segel rapi.',
                'latest' => false,
            ],
            [
                'title' => $isPaid ? "Pembayaran Dikonfirmasi ({$methodLabel})" : "Pesanan Dicatat ({$methodLabel})",
                'time' => $createdTimeOnly,
                'desc' => "Pembayaran sebesar Rp " . number_format($order->total_amount, 0, ',', '.') . " via {$methodLabel} berstatus {$paymentStatusLabel}.",
                'latest' => false,
            ],
        ];
    @endphp

    <main class="page-main orders-page" data-orders-root>
        <div class="orders-shell">
            <div class="du-orders-detail-top">
                <a href="{{ route('orders.index', ['tab' => 'history']) }}" class="du-orders-back-link">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Kembali ke Riwayat Pesanan</span>
                </a>
            </div>

            @if (session('status'))
                <div class="orders-feedback" role="status">{{ session('status') }}</div>
            @endif

            <div class="active-order-wrapper">
                {{-- Hero Banner Card: Header & Progress Bar 4 Tahap (Selesai) --}}
                <article class="order-hero-card">
                    <div class="order-meta-header">
                        <div class="order-meta-left">
                            <div class="order-number-group">
                                <span class="order-number-label">NOMOR PESANAN</span>
                                <span class="order-number-value">#{{ $order->id }}</span>
                            </div>
                            <span class="order-meta-dot" aria-hidden="true">•</span>
                            <div class="order-meta-date">
                                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>{{ $createdAtWib }}</span>
                            </div>
                        </div>

                        <div class="order-meta-actions">
                            <span class="du-orders-payment-pill" style="display: inline-flex; align-items: center; gap: 6px;">
                                <x-payment-logo :method="$order->payment_method" size="sm" />
                                <span>• {{ $paymentStatusLabel }}</span>
                            </span>
                            <span id="order-status-badge-{{ $order->id }}" class="status-pill status-pill--completed">
                                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2.6" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                SELESAI
                            </span>
                        </div>
                    </div>

                    <div class="stepper-section">
                        <div class="stepper-header-row">
                            <span class="stepper-title">ALUR PEMROSESAN PESANAN</span>
                            <span class="stepper-subtitle">Tahap 4 dari 4: Pesanan Selesai</span>
                        </div>

                        <div class="stepper-track-wrap">
                            <div class="stepper-track-base" aria-hidden="true"></div>
                            <div class="stepper-track-fill" style="width: 80%;" aria-hidden="true"></div>

                            <div class="stepper-grid">
                                @foreach ($stepperItems as $stepNum => $stepData)
                                    <div class="step-node is-done {{ $stepNum === 4 ? 'du-orders-step-final' : '' }}" data-step-index="{{ $stepNum }}">
                                        <div class="step-circle" aria-hidden="true">
                                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                stroke-width="2.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </div>
                                        <p class="step-label">{{ $stepData['title'] }}</p>
                                        <p class="step-desc">{{ $stepData['desc'] }}</p>
                                        <p class="step-caption">{{ $stepData['caption'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </article>

                {{-- 2-Column Bento Detail Layout --}}
                <div class="bento-grid">
                    {{-- LEFT COLUMN (7 Cols) --}}
                    <div class="bento-left">
                        <section class="bento-card" aria-labelledby="pickup-heading-{{ $order->id }}">
                            <div class="pickup-card-header">
                                <div class="pickup-title-group">
                                    <div class="pickup-icon-box" aria-hidden="true">
                                        <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="card-eyebrow">RINGKASAN PENGAMBILAN</p>
                                        <h2 id="pickup-heading-{{ $order->id }}" class="card-heading-serif">Pesanan Telah
                                            Diambil</h2>
                                    </div>
                                </div>

                                <div class="verification-code-box">
                                    <span class="verification-label">KODE VERIFIKASI</span>
                                    <span class="verification-value">DU-{{ $verificationCode }}</span>
                                </div>
                            </div>

                            <div class="pickup-highlight-box">
                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <div>
                                    Terima kasih telah berbelanja di <strong>Toko Dapur Unda</strong>. Pesanan Anda telah
                                    selesai diproses dan diserahkan di outlet pada <strong>{{ $updatedAtWib }}</strong>.
                                </div>
                            </div>

                            <div class="pickup-matrix">
                                <div class="pickup-matrix-cell">
                                    <div class="pickup-matrix-label">
                                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M3 10h18M5 10v10h14V10M9 20v-6h6v6" />
                                        </svg>
                                        <span>LOKASI OUTLET</span>
                                    </div>
                                    <p class="pickup-matrix-title">Toko Dapur Unda Pusat</p>
                                    <p class="pickup-matrix-desc">{{ $storeAddress }}</p>
                                </div>

                                <div class="pickup-matrix-cell">
                                    <div class="pickup-matrix-label">
                                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                        <span>PEMBAYARAN</span>
                                    </div>
                                    <div class="pickup-matrix-title"><x-payment-logo :method="$order->payment_method" size="md" /></div>
                                    <p class="pickup-matrix-desc">Status: <strong>{{ $paymentStatusLabel }}</strong></p>
                                </div>
                            </div>

                            <div class="pickup-actions">
                                <button type="button" class="btn-soft-peach" data-copy-order="#{{ $order->id }}">
                                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                    </svg>
                                    <span data-copy-label>Salin No. Pesanan</span>
                                </button>
                            </div>
                        </section>

                        @if ($isPaid)
                            <x-customer.orders.review-card :order="$order" :resolve-product-thumb="$resolveProductThumb"
                                variant="detail" />
                        @endif

                        <section class="bento-card" aria-labelledby="activity-heading-{{ $order->id }}">
                            <div class="activity-header">
                                <div class="activity-title-group">
                                    <div class="activity-icon-box" aria-hidden="true">
                                        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <h3 id="activity-heading-{{ $order->id }}">Log Aktivitas Pesanan</h3>
                                </div>
                                <span class="badge-realtime">Selesai</span>
                            </div>

                            <ol class="activity-trail">
                                @foreach ($activityLogs as $log)
                                    <li class="activity-trail-item {{ $log['latest'] ? 'is-latest' : '' }}">
                                        <span class="activity-dot" aria-hidden="true"></span>
                                        <div class="activity-trail-body">
                                            <div class="activity-trail-top">
                                                <p class="activity-trail-title">{{ $log['title'] }}</p>
                                                <span class="activity-trail-time">{{ $log['time'] }}</span>
                                            </div>
                                            <p class="activity-trail-desc">{{ $log['desc'] }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </section>
                    </div>

                    {{-- RIGHT COLUMN (5 Cols): Rincian Produk Pesanan --}}
                    <div class="bento-right">
                        <section class="bento-card" aria-labelledby="items-heading-{{ $order->id }}">
                            <div class="items-card-header">
                                <div>
                                    <p class="card-eyebrow">ISI KERANJANG</p>
                                    <h3 id="items-heading-{{ $order->id }}">Rincian Produk Pesanan</h3>
                                </div>
                                <span class="badge-item-count">{{ $order->items->count() }} Macam Roti</span>
                            </div>

                            <div class="order-product-list">
                                @foreach ($order->items as $item)
                                    @php
                                        $unitPrice = $item->unit_price
                                            ?? $item->price
                                            ?? ($item->quantity > 0 ? (int) round($item->subtotal / $item->quantity) : 0);
                                        $thumbUrl = $resolveProductThumb($item);
                                        $itemName = filled($item->product_name)
                                            ? $item->product_name
                                            : ($item->product?->name ?? 'Produk Dihapus');
                                    @endphp
                                    <div class="order-product-row">
                                        <div class="order-product-thumb">
                                            @if ($thumbUrl)
                                                <img src="{{ $thumbUrl }}" alt="{{ $itemName }}" loading="lazy" decoding="async">
                                            @else
                                                <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                    stroke-width="1.8" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                                </svg>
                                            @endif
                                        </div>

                                        <div class="order-product-info">
                                            <p class="order-product-name">{{ $itemName }}</p>
                                            <p class="order-product-qty">{{ $item->quantity }} pcs</p>
                                            <div class="order-product-prices">
                                                <span class="order-product-unit">@ Rp
                                                    {{ number_format($unitPrice, 0, ',', '.') }}</span>
                                                <span class="order-product-subtotal">Rp
                                                    {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="financial-box">
                                <div class="financial-row">
                                    <span class="financial-row-label">Subtotal Produk ({{ $order->items->sum('quantity') }}
                                        item)</span>
                                    <span class="financial-row-value">Rp
                                        {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                                </div>
                                <div class="financial-row">
                                    <span class="financial-row-label">Biaya Pengambilan Outlet (Pickup)</span>
                                    <span class="financial-row-value financial-row-value--accent">GRATIS</span>
                                </div>
                                <div class="financial-row">
                                    <span class="financial-row-label">Metode Pembayaran</span>
                                    <span class="financial-row-value"><x-payment-logo :method="$order->payment_method" size="md" /></span>
                                </div>
                                <div class="financial-row">
                                    <span class="financial-row-label">Status Pembayaran</span>
                                    <span class="financial-row-value">{{ $paymentStatusLabel }}</span>
                                </div>

                                <div class="financial-divider" aria-hidden="true"></div>

                                <div class="financial-total-row">
                                    <div>
                                        <p class="financial-total-label">Total Pembayaran</p>
                                        <p class="financial-payment-sub">{{ $paymentStatusLabel }}</p>
                                    </div>
                                    <span class="financial-total-amount">Rp
                                        {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            <a id="order-receipt-btn-{{ $order->id }}" href="{{ route('orders.receipt', $order) }}" class="btn-download-receipt">
                                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span>Unduh Struk (PDF)</span>
                            </a>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </main>

    @include('components.customer.footer')
@endsection

@push('scripts')
    <script src="{{ asset('js/customer-orders.js') }}" defer></script>
@endpush