@extends('layouts.customer')

@section('title', 'Pembayaran BRI Virtual Account Pesanan #' . $order->id . ' — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-va.css') }}">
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

        $rawVaNumber = filled($order->va_number)
            ? preg_replace('/\s+/', '', (string) $order->va_number)
            : null;
        $formattedVaNumber = $rawVaNumber
            ? trim(chunk_split($rawVaNumber, 4, ' '))
            : null;
    @endphp

    <main class="page-main du-va-main">
        <div class="main-content du-va-container">
            <nav class="du-va-topbar" aria-label="Breadcrumb">
                <a href="{{ route('orders.index') }}" class="du-va-back-link">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Kembali ke Daftar Pesanan</span>
                </a>
            </nav>

            <header class="du-va-header">
                <p class="du-va-eyebrow">PEMBAYARAN VIRTUAL ACCOUNT ON-PAGE</p>
                <h1>Selesaikan Pembayaran BRI Virtual Account</h1>
                <p>Salin nomor Virtual Account di bawah ini dan lakukan transfer melalui BRImo atau ATM BRI.</p>
            </header>

            <section
                class="du-va-card"
                data-va-root
                data-status-url="{{ route('customer.orders.payment-status', $order) }}"
                data-orders-url="{{ route('orders.index', ['new_order' => $order->id]) }}"
                data-expires-at="{{ $expiresAtIso }}"
                data-initial-expired="{{ $isExpiredInitial ? 'true' : 'false' }}"
                aria-labelledby="du-va-card-title"
            >
                <div class="du-va-grid">
                    <div class="du-va-primary-col">
                        <div class="du-va-number-panel">
                            <div class="du-va-bank-header">
                                <x-payment-logo method="bri_va" size="lg" />
                                <div class="du-va-bank-identity">
                                    <span class="du-va-bank-title">BRI Virtual Account</span>
                                    <span class="du-va-bank-subtitle">Transfer Virtual Account Bank BRI • Verifikasi Otomatis</span>
                                </div>
                            </div>

                            <div class="du-va-number-body">
                                @if ($order->va_number)
                                    <div class="du-va-number-box">
                                        <div class="du-va-number-meta">
                                            <p class="du-va-number-label">NOMOR VIRTUAL ACCOUNT</p>
                                            <p class="du-va-number-value" data-va-number-display>{{ $formattedVaNumber }}</p>
                                        </div>

                                        <button
                                            type="button"
                                            class="du-va-copy-btn"
                                            data-va-copy-btn
                                            data-va-number="{{ $order->va_number }}"
                                        >
                                            <svg class="du-va-copy-icon-default" width="16" height="16" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                            </svg>
                                            <svg class="du-va-copy-icon-done" width="16" height="16" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span data-va-copy-label>Salin Nomor VA</span>
                                        </button>
                                    </div>
                                @else
                                    <div class="du-va-number-empty">
                                        Nomor BRI Virtual Account belum tersedia untuk pesanan ini.
                                    </div>
                                @endif

                                <p class="du-va-caption">
                                    Status pembayaran diperiksa otomatis setiap 4 detik.
                                </p>
                            </div>
                        </div>

                        <div class="du-va-instructions">
                            <div class="du-va-instructions-header">
                                <h3>Cara Pembayaran BRI Virtual Account</h3>
                                <div class="du-va-guide-tabs" role="tablist" aria-label="Pilih kanal pembayaran BRI">
                                    <button
                                        type="button"
                                        role="tab"
                                        class="du-va-guide-tab is-active"
                                        id="du-va-tab-brimo"
                                        aria-controls="du-va-panel-brimo"
                                        aria-selected="true"
                                        data-va-guide-tab="brimo"
                                    >
                                        BRImo
                                    </button>
                                    <button
                                        type="button"
                                        role="tab"
                                        class="du-va-guide-tab"
                                        id="du-va-tab-atm"
                                        aria-controls="du-va-panel-atm"
                                        aria-selected="false"
                                        data-va-guide-tab="atm"
                                    >
                                        ATM BRI
                                    </button>
                                </div>
                            </div>

                            <div
                                class="du-va-guide-panel"
                                id="du-va-panel-brimo"
                                role="tabpanel"
                                aria-labelledby="du-va-tab-brimo"
                                data-va-guide-panel="brimo"
                            >
                                <ol>
                                    <li>Buka aplikasi <strong>BRImo</strong> dan masuk dengan akun Anda.</li>
                                    <li>Pilih menu <strong>BRIVA</strong> lalu tekan <strong>Pembayaran Baru</strong>.</li>
                                    <li>Masukkan atau tempel nomor Virtual Account <strong>{{ $formattedVaNumber ?? '-' }}</strong>.</li>
                                    <li>Pastikan nominal <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> sesuai, lalu konfirmasi dengan PIN BRImo.</li>
                                </ol>
                            </div>

                            <div
                                class="du-va-guide-panel"
                                id="du-va-panel-atm"
                                role="tabpanel"
                                aria-labelledby="du-va-tab-atm"
                                data-va-guide-panel="atm"
                                hidden
                            >
                                <ol>
                                    <li>Masukkan kartu ATM BRI dan PIN Anda.</li>
                                    <li>Pilih <strong>Transaksi Lain</strong> &rarr; <strong>Pembayaran</strong> &rarr; <strong>Lainnya</strong> &rarr; <strong>BRIVA</strong>.</li>
                                    <li>Masukkan nomor Virtual Account <strong>{{ $formattedVaNumber ?? '-' }}</strong> dan konfirmasi pembayaran sebesar <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>.</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <div class="du-va-info-panel">
                        <h2 id="du-va-card-title" class="du-va-panel-title">Rincian Tagihan</h2>

                        <dl class="du-va-meta">
                            <div class="du-va-meta-row">
                                <dt>Nomor Pesanan</dt>
                                <dd><strong>#{{ $order->id }}</strong></dd>
                            </div>
                            <div class="du-va-meta-row">
                                <dt>Total Pembayaran</dt>
                                <dd class="du-va-amount">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
                            </div>
                            <div class="du-va-meta-row">
                                <dt>Batas Waktu Bayar</dt>
                                <dd>
                                    <span>{{ $expiresAtWib }}</span>
                                    @if ($expiresAtIso)
                                        <span class="du-va-countdown" data-va-countdown>--:--</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="du-va-meta-row">
                                <dt>Pengambilan</dt>
                                <dd>Self-Pickup di Outlet Dapur Unda</dd>
                            </div>
                        </dl>

                        <div
                            class="du-va-status-banner {{ $isExpiredInitial ? 'is-error' : 'is-pending' }}"
                            data-va-status
                            role="status"
                            aria-live="polite"
                        >
                            @if ($isExpiredInitial)
                                Batas waktu pembayaran telah berakhir. Pesanan ini tidak lagi aktif.
                            @else
                                Menunggu pembayaran Anda. Jangan tutup halaman ini sebelum konfirmasi selesai.
                            @endif
                        </div>

                        <div class="du-va-actions">
                            <button
                                type="button"
                                class="button button-primary du-va-btn-check"
                                data-va-check-btn
                                @if ($isExpiredInitial) disabled @endif
                            >
                                Cek Status Pembayaran
                            </button>
                            <a href="{{ route('orders.index') }}" class="du-va-btn-secondary">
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
    <script src="{{ asset('js/customer-va.js') }}" defer></script>
@endpush
