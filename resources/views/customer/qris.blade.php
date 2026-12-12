@extends('layouts.customer')

@section('title', 'Pembayaran QRIS Pesanan #' . $order->id . ' — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-qris.css') }}">
@endpush

@section('content')
    @include('components.customer.header')

    @php
        $expiresAtIso = $order->payment_expires_at?->toIso8601String();
        $expiresAtWib = $order->payment_expires_at
            ? $order->payment_expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
            : '-';
        $isExpiredInitial = in_array($order->payment_status, [
            \App\Models\Order::PAYMENT_STATUS_EXPIRED,
            \App\Models\Order::PAYMENT_STATUS_FAILED,
        ], true)
            || $order->order_status === \App\Models\Order::STATUS_CANCELLED
            || ($order->payment_expires_at !== null && $order->payment_expires_at->isPast());
    @endphp

    <main class="page-main du-qris-main">
        <div class="main-content du-qris-container">
            <nav class="du-qris-topbar" aria-label="Breadcrumb">
                <a href="{{ route('orders.index') }}" class="du-qris-back-link">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Kembali ke Daftar Pesanan</span>
                </a>
            </nav>

            <header class="du-qris-header">
                <p class="du-qris-eyebrow">PEMBAYARAN QRIS ON-PAGE</p>
                <h1>Selesaikan Pembayaran QRIS</h1>
                <p>Pindai kode QRIS di bawah ini menggunakan aplikasi mobile banking atau dompet digital Anda.</p>
            </header>

            <section
                class="du-qris-card"
                data-qris-root
                data-status-url="{{ route('customer.orders.payment-status', $order) }}"
                data-orders-url="{{ route('orders.index', ['new_order' => $order->id]) }}"
                data-expires-at="{{ $expiresAtIso }}"
                data-initial-expired="{{ $isExpiredInitial ? 'true' : 'false' }}"
                aria-labelledby="du-qris-card-title"
            >
                <div class="du-qris-grid">
                    <div class="du-qris-qr-panel">
                        <div class="du-qris-identity-header">
                            <div style="display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: center;">
                                <x-payment-logo method="qris" size="lg" />
                                <span class="du-qris-identity-badge">Pembayaran Instan</span>
                            </div>
                            <p class="du-qris-identity-subtitle">
                                Scan menggunakan GoPay, OVO, DANA, ShopeePay, atau Mobile Banking
                            </p>
                        </div>

                        <div class="du-qris-qr-body">
                            @if ($order->qris_url)
                                <div class="du-qris-qr-frame">
                                    <img
                                        src="{{ $order->qris_url }}"
                                        alt="Kode QRIS untuk Pesanan #{{ $order->id }}"
                                        class="du-qris-qr-image"
                                        data-qris-image
                                        loading="eager"
                                    >
                                </div>

                                <a
                                    href="{{ route('orders.download-qr', $order) }}"
                                    download="QRIS-Dapur-Unda-{{ $order->order_number ?? $order->id }}.png"
                                    class="du-qris-btn-download"
                                    data-qris-download-btn
                                >
                                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"
                                        aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3" />
                                    </svg>
                                    <span data-qris-download-label>Unduh Kode QR</span>
                                </a>
                            @else
                                <div class="du-qris-qr-empty">
                                    Kode QRIS belum tersedia untuk pesanan ini.
                                </div>
                            @endif

                            <p class="du-qris-qr-caption">
                                Status pembayaran diperiksa otomatis setiap 4 detik.
                            </p>
                        </div>
                    </div>

                    <div class="du-qris-info-panel">
                        <h2 id="du-qris-card-title" class="du-qris-panel-title">Rincian Tagihan</h2>

                        <dl class="du-qris-meta">
                            <div class="du-qris-meta-row">
                                <dt>Nomor Pesanan</dt>
                                <dd><strong>#{{ $order->id }}</strong></dd>
                            </div>
                            <div class="du-qris-meta-row">
                                <dt>Total Pembayaran</dt>
                                <dd class="du-qris-amount">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
                            </div>
                            <div class="du-qris-meta-row">
                                <dt>Batas Waktu Bayar</dt>
                                <dd>
                                    <span>{{ $expiresAtWib }}</span>
                                    @if ($expiresAtIso)
                                        <span class="du-qris-countdown" data-qris-countdown>--:--</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="du-qris-meta-row">
                                <dt>Pengambilan</dt>
                                <dd>Self-Pickup di Outlet Dapur Unda</dd>
                            </div>
                        </dl>

                        <div
                            class="du-qris-status-banner {{ $isExpiredInitial ? 'is-error' : 'is-pending' }}"
                            data-qris-status
                            role="status"
                            aria-live="polite"
                        >
                            @if ($isExpiredInitial)
                                Batas waktu pembayaran telah berakhir. Pesanan ini tidak lagi aktif.
                            @else
                                Menunggu pembayaran Anda. Jangan tutup halaman ini sebelum konfirmasi selesai.
                            @endif
                        </div>

                        <div class="du-qris-instructions">
                            <h3>Cara Pembayaran QRIS</h3>
                            <ol>
                                <li>Buka aplikasi e-wallet (GoPay, OVO, DANA, ShopeePay) atau mobile banking yang mendukung QRIS.</li>
                                <li>Pilih menu <strong>Scan / Bayar QRIS</strong> dan arahkan kamera ke kode QR di samping.</li>
                                <li>Periksa nominal <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> atas nama Dapur Unda, lalu konfirmasi pembayaran.</li>
                                <li>Tunggu beberapa detik atau tekan tombol <strong>Cek Status Pembayaran</strong> untuk memperbarui status secara langsung.</li>
                            </ol>
                        </div>

                        <div class="du-qris-actions">
                            <button
                                type="button"
                                class="button button-primary du-qris-btn-check"
                                data-qris-check-btn
                                @if ($isExpiredInitial) disabled @endif
                            >
                                Cek Status Pembayaran
                            </button>
                            <a href="{{ route('orders.index') }}" class="du-qris-btn-secondary">
                                Lihat Daftar Pesanan
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    @include('components.customer.footer')
@endsection

@push('scripts')
    <script src="{{ asset('js/customer-qris.js') }}" defer></script>
@endpush
