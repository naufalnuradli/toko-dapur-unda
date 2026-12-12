@extends('layouts.customer')

@section('title', 'Status & Riwayat Pesanan — Toko Dapur Unda')

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite('resources/css/app.css')
    <link rel="stylesheet" href="{{ asset('css/customer-orders.css') }}">
@endpush

@section('content')
    @include('components.customer.header')

    @php
        $productsById = $products->keyBy('id');
        $productsByName = $products->keyBy('name');

        $statusMeta = [
            \App\Models\Order::STATUS_AWAITING_PAYMENT => [
                'label' => 'MENUNGGU PEMBAYARAN',
                'pillClass' => 'status-pill--pending',
                'step' => 1,
                'stageSummary' => 'Tahap 1 dari 4: Menunggu Pembayaran',
            ],
            \App\Models\Order::STATUS_AWAITING_PROCESSING => [
                'label' => 'PESANAN MASUK',
                'pillClass' => 'status-pill--incoming',
                'step' => 1,
                'stageSummary' => 'Tahap 1 dari 4: Pesanan Masuk',
            ],
            \App\Models\Order::STATUS_PACKAGED => [
                'label' => 'SEDANG DIKEMAS',
                'pillClass' => 'status-pill--packaged',
                'step' => 2,
                'stageSummary' => 'Tahap 2 dari 4: Sedang Dikemas',
            ],
            \App\Models\Order::STATUS_READY_FOR_PICKUP => [
                'label' => 'SIAP DIAMBIL DI OUTLET',
                'pillClass' => 'status-pill--ready',
                'step' => 3,
                'stageSummary' => 'Tahap 3 dari 4: Paket Siap Ambil',
            ],
            \App\Models\Order::STATUS_COMPLETED => [
                'label' => 'SELESAI',
                'pillClass' => 'status-pill--completed',
                'step' => 4,
                'stageSummary' => 'Tahap 4 dari 4: Pesanan Selesai',
            ],
        ];

        $resolvePaymentInfo = static function (\App\Models\Order $order): array {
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
            $statusLabel = match (true) {
                $isPaid => 'Lunas',
                $isCash => 'Belum Lunas (Tunai di Toko)',
                $order->payment_status === \App\Models\Order::PAYMENT_STATUS_EXPIRED => 'Kadaluarsa',
                $order->payment_status === \App\Models\Order::PAYMENT_STATUS_FAILED => 'Gagal',
                $order->payment_status === \App\Models\Order::PAYMENT_STATUS_REFUNDED => 'Dikembalikan',
                default => 'Belum Lunas',
            };

            return [
                'isCash' => $isCash,
                'isPaid' => $isPaid,
                'methodLabel' => $methodLabel,
                'statusLabel' => $statusLabel,
            ];
        };

        $resolveProductThumb = static function ($item) use ($productsById, $productsByName): ?string {
            $product = null;
            if (isset($item->product_id) && $productsById->has($item->product_id)) {
                $product = $productsById->get($item->product_id);
            } elseif ($productsByName->has($item->product_name)) {
                $product = $productsByName->get($item->product_name);
            }

            $rawPath = $item->product_image
                ?? $product?->image_url
                ?? $product?->image
                ?? $product?->photo
                ?? null;

            if (! filled($rawPath)) {
                return null;
            }

            if (str_starts_with((string) $rawPath, 'http://') || str_starts_with((string) $rawPath, 'https://') || str_starts_with((string) $rawPath, '/')) {
                return (string) $rawPath;
            }

            return asset('storage/' . ltrim((string) $rawPath, '/'));
        };

        $storeAddress = 'Jl. Raden Benggali no. 1 Perumahan Taman Sindang (eks pabrik es) kec. Sindang, Indramayu 45222';
        $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($storeAddress);
    @endphp

    <main class="page-main orders-page" data-orders-root>
        <div class="orders-shell">
            {{-- Header Context & Quick Switcher --}}
            <header class="orders-top-bar">
                <div class="orders-top-copy">
                    <h1 id="orders-title">Status &amp; Riwayat Pesanan</h1>
                    <p>Pantau kesiapan paket roti Anda secara seketika sebelum pengambilan di gerai.</p>
                </div>

                <div
                    class="du-orders-tabs"
                    role="tablist"
                    aria-label="Filter status pesanan"
                    data-orders-tabs
                    data-initial-tab="{{ $activeTab }}"
                >
                    <span class="du-orders-tab-pill" aria-hidden="true" data-orders-tab-pill></span>
                    <button
                        type="button"
                        role="tab"
                        id="tab-btn-active"
                        class="du-orders-tab-btn {{ $activeTab === 'active' ? 'is-active' : '' }}"
                        aria-controls="tab-panel-active"
                        aria-selected="{{ $activeTab === 'active' ? 'true' : 'false' }}"
                        tabindex="{{ $activeTab === 'active' ? '0' : '-1' }}"
                        data-tab-target="active"
                    >
                        <span class="du-orders-tab-dot" aria-hidden="true"></span>
                        <span>Pesanan Berjalan</span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-btn-history"
                        class="du-orders-tab-btn {{ $activeTab === 'history' ? 'is-active' : '' }}"
                        aria-controls="tab-panel-history"
                        aria-selected="{{ $activeTab === 'history' ? 'true' : 'false' }}"
                        tabindex="{{ $activeTab === 'history' ? '0' : '-1' }}"
                        data-tab-target="history"
                    >
                        <span class="du-orders-tab-dot" aria-hidden="true"></span>
                        <span>Riwayat Selesai ({{ $completedOrders->count() }})</span>
                    </button>
                </div>
            </header>

            @if (session('status'))
                <div class="orders-feedback" role="status">{{ session('status') }}</div>
            @endif

            @if ($highlightOrderId)
                <div class="orders-feedback orders-feedback-new" role="status" data-new-order-banner>
                    <strong>Pesanan #{{ $highlightOrderId }} berhasil dibuat!</strong> Pantau status pengemasan dan bukti pengambilan Anda di bawah ini.
                </div>
            @endif

            {{-- TAB 1: PESANAN BERJALAN --}}
            <section
                id="tab-panel-active"
                role="tabpanel"
                aria-labelledby="tab-btn-active"
                class="du-orders-tab-panel orders-tab-panel active-order-stack"
                @if ($activeTab !== 'active') hidden @endif
            >
                @forelse ($activeOrders as $order)
                    @php
                        $meta = $statusMeta[$order->order_status] ?? $statusMeta[\App\Models\Order::STATUS_AWAITING_PROCESSING];
                        $currentStep = $meta['step'];
                        $verificationCode = substr(str_pad((string) $order->id, 4, '0', STR_PAD_LEFT), -4);
                        $payment = $resolvePaymentInfo($order);
                        $canContinueQris = $order->order_status === \App\Models\Order::STATUS_AWAITING_PAYMENT
                            && $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PENDING
                            && $order->payment_method === 'qris'
                            && filled($order->qris_url);
                        $canContinueBriVa = $order->order_status === \App\Models\Order::STATUS_AWAITING_PAYMENT
                            && $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PENDING
                            && $order->payment_method === 'bri_va'
                            && filled($order->va_number);

                        $pickupHours = '07.00 - 20.00 WIB';
                        if (filled($order->pickup_opens_at) && filled($order->pickup_closes_at)) {
                            $pickupHours = substr((string) $order->pickup_opens_at, 0, 5) . ' - ' . substr((string) $order->pickup_closes_at, 0, 5) . ' WIB';
                        }

                        $trackFillPercent = match ($currentStep) {
                            1 => '14%',
                            2 => '44%',
                            3 => '68%',
                            4 => '80%',
                            default => '0%',
                        };

                        $createdAtWib = $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB';
                        $createdTimeOnly = $order->created_at->timezone('Asia/Jakarta')->translatedFormat('H:i') . ' WIB';
                        $updatedTimeOnly = $order->updated_at->timezone('Asia/Jakarta')->translatedFormat('H:i') . ' WIB';

                        $stepperItems = [
                            1 => [
                                'title' => '1. Pesanan Masuk',
                                'desc' => $order->order_status === \App\Models\Order::STATUS_AWAITING_PAYMENT
                                    ? 'Pesanan tercatat, menunggu penyelesaian pembayaran'
                                    : 'Pesanan diterima sistem dan masuk antrean outlet',
                                'caption' => $currentStep > 1 ? "{$createdTimeOnly} • Sukses" : ($order->order_status === \App\Models\Order::STATUS_AWAITING_PAYMENT ? 'MENUNGGU BAYAR' : 'SEDANG DIPROSES'),
                            ],
                            2 => [
                                'title' => '2. Dikemas',
                                'desc' => 'Roti Anda sedang disiapkan dan dikemas sesuai pesanan',
                                'caption' => $currentStep > 2 ? "{$updatedTimeOnly} • Rapi" : ($currentStep === 2 ? 'SEDANG DIKEMAS' : 'Menunggu Antrean'),
                            ],
                            3 => [
                                'title' => '3. Siap Diambil',
                                'desc' => 'Pesanan telah rapi di konter pickup outlet, siap diambil',
                                'caption' => $currentStep > 3 ? 'Selesai' : ($currentStep === 3 ? 'TERSEDIA SEKARANG' : 'Menunggu Pengemasan'),
                            ],
                            4 => [
                                'title' => '4. Selesai',
                                'desc' => 'Pesanan telah selesai dan sudah diambil',
                                'caption' => $currentStep === 4 ? 'Selesai' : 'Menunggu Pengambilan',
                            ],
                        ];

                        $activityLogs = [];
                        if ($currentStep >= 3) {
                            $activityLogs[] = [
                                'title' => 'Paket Roti Telah Siap di Konter',
                                'time' => $currentStep === 3 ? $updatedTimeOnly : 'Selesai',
                                'desc' => "Pesanan Anda telah dimasukkan ke kantong berlabel nomor #{$verificationCode} oleh Staf Outlet.",
                                'latest' => true,
                            ];
                        }
                        if ($currentStep >= 2) {
                            $activityLogs[] = [
                                'title' => 'Pengemasan Pesanan Diproses',
                                'time' => $currentStep === 2 ? $updatedTimeOnly : $createdTimeOnly,
                                'desc' => 'Staf Toko Dapur Unda menyiapkan dan mengemas roti pilihan Anda dengan segel rapi.',
                                'latest' => $currentStep === 2,
                            ];
                        }
                        $activityLogs[] = [
                            'title' => $payment['isPaid']
                                ? 'Pembayaran Dikonfirmasi (' . $payment['methodLabel'] . ')'
                                : ($payment['isCash'] ? 'Pesanan Diterima (Tunai di Toko)' : 'Pesanan Menunggu Pembayaran'),
                            'time' => $createdTimeOnly,
                            'desc' => $payment['isPaid']
                                ? "Pelunasan sebesar Rp " . number_format($order->total_amount, 0, ',', '.') . " via {$payment['methodLabel']} telah terverifikasi."
                                : ($payment['isCash']
                                    ? 'Silakan lakukan pembayaran tunai langsung di kasir saat mengambil pesanan.'
                                    : "Silakan selesaikan pembayaran {$payment['methodLabel']} agar pesanan dapat segera diproses."),
                            'latest' => $currentStep === 1,
                        ];
                    @endphp

                    <div
                        class="active-order-wrapper"
                        data-realtime-order
                        data-order-id="{{ $order->id }}"
                        data-status-url="{{ route('customer.orders.status-realtime', $order) }}"
                        data-current-status="{{ $order->order_status }}"
                        data-current-payment-status="{{ $order->payment_status }}"
                        data-current-step="{{ $currentStep }}"
                        data-created-time="{{ $createdTimeOnly }}"
                        @if ($highlightOrderId === $order->id) data-highlight-order @endif
                    >
                        {{-- Hero Banner Card: Header & Progress Bar 4 Tahap --}}
                        <article class="order-hero-card {{ $highlightOrderId === $order->id ? 'is-highlighted' : '' }}">
                            <div class="order-meta-header">
                                <div class="order-meta-left">
                                    <div class="order-number-group">
                                        <span class="order-number-label">NOMOR PESANAN</span>
                                        <span class="order-number-value">#{{ $order->id }}</span>
                                    </div>
                                    <span class="order-meta-dot" aria-hidden="true">•</span>
                                    <div class="order-meta-date">
                                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>{{ $createdAtWib }}</span>
                                    </div>
                                </div>

                                <div class="order-meta-actions">
                                    <span id="order-status-badge-{{ $order->id }}" class="status-pill {{ $meta['pillClass'] }}" data-order-status-badge>
                                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7l1.664-3.328A2 2 0 016.453 2.5h11.094a2 2 0 011.789 1.172L21 7M3 7v11a2 2 0 002 2h14a2 2 0 002-2V7M3 7h18" />
                                        </svg>
                                        <span data-order-status-text>{{ $meta['label'] }}</span>
                                    </span>

                                    <a
                                        id="order-final-receipt-btn-{{ $order->id }}"
                                        href="{{ route('orders.receipt', $order) }}"
                                        class="btn-download-receipt-inline"
                                        data-final-receipt-btn
                                        hidden
                                    >
                                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span>Unduh Struk (PDF)</span>
                                    </a>

                                    @if ($canContinueQris)
                                        <a href="{{ route('customer.orders.qris', $order) }}" class="btn-xendit-pay" data-continue-payment-btn>
                                            Lanjut Bayar QRIS
                                        </a>
                                    @elseif ($canContinueBriVa)
                                        <a href="{{ route('customer.orders.va', $order) }}" class="btn-xendit-pay" data-continue-payment-btn>
                                            Lanjut Bayar BRI VA
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <div class="stepper-section">
                                <div class="stepper-header-row">
                                    <span class="stepper-title">ALUR PEMROSESAN PESANAN</span>
                                    <span id="order-stepper-subtitle-{{ $order->id }}" class="stepper-subtitle" data-stepper-subtitle>{{ $meta['stageSummary'] }}</span>
                                </div>

                                <div class="stepper-track-wrap">
                                    <div class="stepper-track-base" aria-hidden="true"></div>
                                    <div class="stepper-track-fill" data-stepper-fill style="width: {{ $trackFillPercent }};" aria-hidden="true"></div>

                                    <div class="stepper-grid">
                                        @foreach ($stepperItems as $stepNum => $stepData)
                                            @php
                                                $nodeState = $stepNum < $currentStep
                                                    ? 'is-done'
                                                    : ($stepNum === $currentStep ? 'is-current' : 'is-pending');
                                            @endphp
                                            <div class="step-node {{ $nodeState }}" data-step-index="{{ $stepNum }}">
                                                <div class="step-circle" data-step-circle aria-hidden="true">
                                                    @if ($stepNum < $currentStep)
                                                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                    @elseif ($stepNum === $currentStep)
                                                        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                                        </svg>
                                                    @else
                                                        {{ $stepNum }}
                                                    @endif
                                                </div>
                                                <p class="step-label">{{ $stepData['title'] }}</p>
                                                <p class="step-desc" data-step-desc>{{ $stepData['desc'] }}</p>
                                                <p class="step-caption" data-step-caption>{{ $stepData['caption'] }}</p>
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
                                {{-- Kartu Kiri Atas: Instruksi Pengambilan Outlet --}}
                                <section class="bento-card" aria-labelledby="pickup-heading-{{ $order->id }}">
                                    <div class="pickup-card-header">
                                        <div class="pickup-title-group">
                                            <div class="pickup-icon-box" aria-hidden="true">
                                                <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="card-eyebrow">TIKET PENGAMBILAN KASIR</p>
                                                <h2 id="pickup-heading-{{ $order->id }}" class="card-heading-serif">Instruksi Pengambilan Outlet</h2>
                                            </div>
                                        </div>

                                        <div class="verification-code-box">
                                            <span class="verification-label">KODE VERIFIKASI</span>
                                            <span class="verification-value">DU-{{ $verificationCode }}</span>
                                        </div>
                                    </div>

                                    <div class="pickup-highlight-box">
                                        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <div>
                                            Silakan tunjukkan nomor pesanan ini ke staf kasir di
                                            <strong>Outlet Dapur Unda ({{ $storeAddress }})</strong>.
                                            Roti Anda disiapkan untuk pengambilan langsung di toko.
                                        </div>
                                    </div>

                                    <div class="pickup-matrix">
                                        <div class="pickup-matrix-cell">
                                            <div class="pickup-matrix-label">
                                                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M5 10v10h14V10M9 20v-6h6v6" />
                                                </svg>
                                                <span>LOKASI OUTLET</span>
                                            </div>
                                            <p class="pickup-matrix-title">Toko Dapur Unda Pusat</p>
                                            <p class="pickup-matrix-desc">{{ $storeAddress }}</p>
                                        </div>

                                        <div class="pickup-matrix-cell">
                                            <div class="pickup-matrix-label">
                                                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>JAM OPERASIONAL PICKUP</span>
                                            </div>
                                            <p class="pickup-matrix-title">{{ $pickupHours }}</p>
                                            <p class="pickup-matrix-desc">Outlet tutup pada pukul 20.00 WIB</p>
                                        </div>
                                    </div>

                                    <div class="pickup-actions">
                                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="btn-soft-peach">
                                            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                            </svg>
                                            <span>Buka Google Maps</span>
                                        </a>

                                        <button type="button" class="btn-soft-peach" data-copy-order="#{{ $order->id }}">
                                            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                            </svg>
                                            <span data-copy-label>Salin No. Pesanan</span>
                                        </button>
                                    </div>
                                </section>

                                {{-- Kartu Kiri Bawah: Log Aktivitas Pesanan (Tanpa WhatsApp) --}}
                                <section class="bento-card" aria-labelledby="activity-heading-{{ $order->id }}">
                                    <div class="activity-header">
                                        <div class="activity-title-group">
                                            <div class="activity-icon-box" aria-hidden="true">
                                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                                </svg>
                                            </div>
                                            <h3 id="activity-heading-{{ $order->id }}">Log Aktivitas Pesanan</h3>
                                        </div>
                                        <span class="badge-realtime">Real-Time</span>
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
                                                        <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                                        </svg>
                                                    @endif
                                                </div>

                                                <div class="order-product-info">
                                                    <p class="order-product-name">{{ $itemName }}</p>
                                                    <p class="order-product-qty">{{ $item->quantity }} pcs</p>
                                                    <div class="order-product-prices">
                                                        <span class="order-product-unit">@ Rp {{ number_format($unitPrice, 0, ',', '.') }}</span>
                                                        <span class="order-product-subtotal">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="financial-box">
                                        <div class="financial-row">
                                            <span class="financial-row-label">Subtotal Produk ({{ $order->items->sum('quantity') }} item)</span>
                                            <span class="financial-row-value">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="financial-row">
                                            <span class="financial-row-label">Biaya Pengambilan Outlet (Pickup)</span>
                                            <span class="financial-row-value financial-row-value--accent">GRATIS</span>
                                        </div>
                                        <div class="financial-row">
                                            <span class="financial-row-label">Metode Pembayaran</span>
                                            <span class="financial-row-value"><x-payment-logo :method="$order->payment_method" size="md" /></span>
                                        </div>

                                        <div class="financial-divider" aria-hidden="true"></div>

                                        <div class="financial-total-row">
                                            <div>
                                                <p class="financial-total-label">Total Bayar</p>
                                                <p id="order-payment-status-{{ $order->id }}" class="financial-payment-sub" data-order-payment-status>{{ $payment['statusLabel'] }}</p>
                                            </div>
                                            <span class="financial-total-amount">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                                        </div>
                                    </div>

                                    <a id="order-receipt-btn-{{ $order->id }}" href="{{ route('orders.receipt', $order) }}" class="btn-download-receipt" data-order-receipt-btn>
                                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span>Unduh Struk / Bukti Pengambilan</span>
                                    </a>
                                </section>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="orders-empty-card">
                        <div class="orders-empty-icon" aria-hidden="true">
                            <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                        </div>
                        <h2>Belum ada pesanan berjalan</h2>
                        <p>Pilih roti segar favorit Anda dari katalog Toko Dapur Unda, lalu pantau status pengemasannya di sini.</p>
                        <a href="{{ route('home') }}#katalog" class="btn-empty-cta">Jelajahi Katalog Menu</a>
                    </div>
                @endforelse
            </section>

            {{-- TAB 2: RIWAYAT SELESAI --}}
            <section
                id="tab-panel-history"
                role="tabpanel"
                aria-labelledby="tab-btn-history"
                class="du-orders-tab-panel orders-tab-panel history-stack"
                @if ($activeTab !== 'history') hidden @endif
            >
                @forelse ($completedOrders as $order)
                    @php
                        $payment = $resolvePaymentInfo($order);
                        $isCompletedPaid = $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PAID;
                        $createdAtWib = $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB';
                        $isHistoryInitiallyOpen = (string) old('review_order_id') === (string) $order->id;
                    @endphp

                    <div class="du-orders-history-item history-card {{ $isHistoryInitiallyOpen ? 'is-open' : '' }}" data-history-item>
                        <button
                            type="button"
                            class="history-card-trigger du-orders-history-trigger"
                            aria-expanded="{{ $isHistoryInitiallyOpen ? 'true' : 'false' }}"
                            aria-controls="history-detail-{{ $order->id }}"
                            data-history-toggle
                        >
                            <div class="history-card-left">
                                <div class="history-card-title-row">
                                    <h2 class="history-card-title">Pesanan #{{ $order->id }}</h2>
                                    <span class="status-pill status-pill--completed">Selesai</span>
                                </div>
                                <p class="history-card-date">{{ $createdAtWib }}</p>
                            </div>

                            <div class="history-card-right">
                                <div class="history-card-total">
                                    <span>Total Harga</span>
                                    <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>
                                </div>
                                <svg class="history-chevron du-orders-history-chevron" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </button>

                        <div id="history-detail-{{ $order->id }}" class="du-orders-history-body" aria-hidden="{{ $isHistoryInitiallyOpen ? 'false' : 'true' }}" @if (! $isHistoryInitiallyOpen) inert @endif data-history-body>
                            <div class="du-orders-history-inner">
                                <div class="du-orders-history-panel-content">
                                    <a href="{{ route('orders.show', $order) }}" class="history-detail-box du-orders-history-detail-card">
                                        <div class="du-orders-history-detail-link">
                                            <span>Rincian Item Produk</span>
                                            <span class="du-orders-history-detail-cta">
                                                <span>Lihat Detail</span>
                                                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                                </svg>
                                            </span>
                                        </div>
                                        @foreach ($order->items as $item)
                                            @php
                                                $unitPrice = $item->unit_price
                                                    ?? $item->price
                                                    ?? ($item->quantity > 0 ? (int) round($item->subtotal / $item->quantity) : 0);
                                            @endphp
                                            <div class="history-item-row">
                                                <div>
                                                    <strong>{{ filled($item->product_name) ? $item->product_name : ($item->product?->name ?? 'Produk Dihapus') }}</strong>
                                                    <div class="order-product-qty">{{ $item->quantity }} × Rp {{ number_format($unitPrice, 0, ',', '.') }}</div>
                                                </div>
                                                <strong>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</strong>
                                            </div>
                                        @endforeach

                                        <div class="history-payment-meta">
                                            <span style="display: inline-flex; align-items: center; gap: 6px;">Metode: <x-payment-logo :method="$order->payment_method" size="sm" /></span>
                                            <span>Status Pembayaran: <strong>{{ $payment['statusLabel'] }}</strong></span>
                                        </div>
                                    </a>

                                    @if ($isCompletedPaid)
                                        <x-customer.orders.review-card
                                            :order="$order"
                                            :resolve-product-thumb="$resolveProductThumb"
                                            variant="inline"
                                        />
                                    @endif

                                    <div class="history-actions">
                                        <a href="{{ route('orders.receipt', $order) }}" class="btn-history-pdf">
                                            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            <span>Unduh Struk (PDF)</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="orders-empty-card">
                        <h2>Belum ada riwayat pesanan selesai</h2>
                        <p>Pesanan yang sudah Anda ambil dan selesai diproses akan tersimpan rapi di sini.</p>
                    </div>
                @endforelse
            </section>
        </div>
    </main>

    @include('components.customer.footer')
@endsection

@push('scripts')
    <script src="{{ asset('js/customer-orders.js') }}" defer></script>
@endpush
