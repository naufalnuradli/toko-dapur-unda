@extends('layouts.admin')

@section('title', 'Detail Pesanan — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-orders.css') }}">
@endpush

@php
    $orderStatusLabels = [
        \App\Models\Order::STATUS_AWAITING_PAYMENT => 'Menunggu Pembayaran',
        \App\Models\Order::STATUS_AWAITING_PROCESSING => 'Pesanan Masuk',
        \App\Models\Order::STATUS_PACKAGED => 'Dikemas',
        \App\Models\Order::STATUS_READY_FOR_PICKUP => 'Siap Diambil',
        \App\Models\Order::STATUS_COMPLETED => 'Selesai',
        \App\Models\Order::STATUS_CANCELLED => 'Dibatalkan',
    ];
    $paymentMethodLabels = [
        'qris' => 'QRIS',
        'bri_va' => 'BRI Virtual Account',
        'cash' => 'Tunai di Toko',
    ];
    $paymentStatusLabels = [
        \App\Models\Order::PAYMENT_STATUS_UNPAID => $order->payment_method === 'cash' ? 'Belum Dibayar (Tunai)' : 'Belum Dibayar',
        \App\Models\Order::PAYMENT_STATUS_PENDING => 'Menunggu Pembayaran',
        \App\Models\Order::PAYMENT_STATUS_PAID => 'Lunas',
        \App\Models\Order::PAYMENT_STATUS_FAILED => 'Gagal',
        \App\Models\Order::PAYMENT_STATUS_EXPIRED => 'Kedaluwarsa',
        \App\Models\Order::PAYMENT_STATUS_REFUNDED => 'Dikembalikan',
    ];
    $orderStatusClass = match ($order->order_status) {
        \App\Models\Order::STATUS_AWAITING_PAYMENT => 'is-awaiting-payment',
        \App\Models\Order::STATUS_AWAITING_PROCESSING => 'is-awaiting-processing',
        \App\Models\Order::STATUS_PACKAGED => 'is-packaged',
        \App\Models\Order::STATUS_READY_FOR_PICKUP => 'is-ready',
        \App\Models\Order::STATUS_COMPLETED => 'is-completed',
        default => 'is-cancelled',
    };
    $paymentBadgeClass = match ($order->payment_status) {
        \App\Models\Order::PAYMENT_STATUS_PAID => 'is-paid',
        \App\Models\Order::PAYMENT_STATUS_PENDING => 'is-pending',
        \App\Models\Order::PAYMENT_STATUS_UNPAID => 'is-unpaid',
        \App\Models\Order::PAYMENT_STATUS_FAILED,
        \App\Models\Order::PAYMENT_STATUS_EXPIRED,
        \App\Models\Order::PAYMENT_STATUS_REFUNDED => 'is-failed',
        default => 'is-unpaid',
    };
    $orderNumber = '#ORD-'.$order->created_at->timezone('Asia/Jakarta')->format('Ym').'-'.str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
    $isMidtransProduction = filter_var(
        config('services.midtrans.is_production', false),
        FILTER_VALIDATE_BOOLEAN,
    );
    $showQrisSandboxTools = ! $isMidtransProduction && ! empty($order->qris_url);
@endphp

@section('content')
    <div class="admin-order-detail-page">
    <div class="admin-page-heading admin-order-page-heading">
        <div>
            <p class="admin-eyebrow">Kelola Pesanan</p>
            <h1>Rincian Pesanan</h1>
            <p>{{ $orderNumber }} · Dibuat {{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
        </div>
        <a class="admin-button admin-order-back-btn" href="{{ route('admin.orders.index') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M19 12H5"></path>
                <path d="m12 19-7-7 7-7"></path>
            </svg>
            <span>Kembali ke Pesanan</span>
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

    <div class="admin-order-detail-grid">
        <section class="admin-order-detail-panel" aria-labelledby="customer-detail-title">
            <div class="admin-detail-panel-heading">
                <h2 id="customer-detail-title">Informasi Pemesan</h2>
                <span class="admin-order-status {{ $orderStatusClass }}">{{ $orderStatusLabels[$order->order_status] ?? $order->order_status }}</span>
            </div>
            <dl class="admin-order-detail-list">
                <div><dt>Nama</dt><dd>{{ $order->customer_name }}</dd></div>
                <div>
                    <dt>WhatsApp</dt>
                    <dd>
                        <a href="https://wa.me/{{ ltrim(preg_replace('/\D+/', '', $order->customer_whatsapp), '0') }}" target="_blank" rel="noopener noreferrer">
                            {{ $order->customer_whatsapp }}
                        </a>
                    </dd>
                </div>
                <div><dt>Waktu pesanan</dt><dd>{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd></div>
                <div>
                    <dt>Jadwal pengambilan</dt>
                    <dd>
                        <span class="admin-detail-pill is-warm">Ambil di Outlet · {{ $order->pickup_date->format('d M Y') }}, {{ substr($order->pickup_opens_at, 0, 5) }}–{{ substr($order->pickup_closes_at, 0, 5) }} WIB</span>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="admin-order-detail-panel" aria-labelledby="payment-detail-title">
            <div class="admin-detail-panel-heading">
                <h2 id="payment-detail-title">Pembayaran</h2>
                <span class="admin-payment-badge {{ $paymentBadgeClass }}">
                    {{ $paymentStatusLabels[$order->payment_status] ?? $order->payment_status }}
                </span>
            </div>
            <dl class="admin-order-detail-list">
                <div>
                    <dt>Metode</dt>
                    <dd><x-payment-logo :method="$order->payment_method" size="md" /></dd>
                </div>
                <div><dt>Total pesanan</dt><dd class="admin-order-total">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd></div>
            </dl>

            @if ($showQrisSandboxTools)
                <div class="admin-qris-sandbox-box">
                    <div class="admin-qris-sandbox-header">
                        <span>Mode Sandbox · QRIS Simulator</span>
                        <span class="admin-qris-sandbox-badge">Sandbox</span>
                    </div>
                    <div class="admin-qris-sandbox-actions">
                        <button
                            type="button"
                            class="admin-button admin-qris-sandbox-copy-btn"
                            data-copy-qris-url="{{ $order->qris_url }}"
                        >
                            Salin URL QR Simulator
                        </button>
                        <a
                            href="https://simulator.sandbox.midtrans.com/qris/index"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="admin-button admin-qris-sandbox-link"
                        >
                            Buka Midtrans QRIS Simulator
                        </a>
                    </div>
                </div>
            @endif

            @if (
                $order->payment_method === 'cash'
                && $order->order_status === \App\Models\Order::STATUS_READY_FOR_PICKUP
                && $order->payment_status === \App\Models\Order::PAYMENT_STATUS_UNPAID
            )
                <form method="POST" action="{{ route('admin.orders.cash-payment', $order) }}" class="admin-confirm-payment-form">
                    @csrf
                    <button class="admin-button admin-button-primary" type="submit">Konfirmasi Pembayaran Tunai</button>
                    <p>Konfirmasi hanya setelah uang diterima di toko.</p>
                </form>
            @endif

            @if ($order->payment_status === \App\Models\Order::PAYMENT_STATUS_PAID && $order->order_status === \App\Models\Order::STATUS_CANCELLED)
                <p class="admin-payment-note">Pesanan dibatalkan setelah dibayar. Status pembayaran tetap tercatat Lunas; proses pengembalian dana harus ditangani terpisah.</p>
            @endif
        </section>
    </div>

    <section class="admin-order-detail-panel admin-order-items-panel" aria-labelledby="order-items-title">
        <div class="admin-detail-panel-heading">
            <div>
                <h2 id="order-items-title">Produk dalam Pesanan</h2>
                <p>Nama, harga, kuantitas, dan subtotal disimpan sebagai snapshot saat pesanan dibuat.</p>
            </div>
            <span>{{ $order->items->count() }} produk</span>
        </div>
        <div class="admin-order-items-table-scroll">
            <table class="admin-order-items-table">
                <thead>
                    <tr>
                        <th scope="col">Nama Produk</th>
                        <th scope="col">Harga Satuan</th>
                        <th scope="col">Kuantitas</th>
                        <th scope="col">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ filled($item->product_name) ? $item->product_name : ($item->product?->name ?? 'Produk Dihapus') }}</td>
                            <td>Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                            <td>{{ number_format($item->quantity) }} pcs</td>
                            <td>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><th colspan="3" scope="row">Total</th><td>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td></tr>
                </tfoot>
            </table>
        </div>
    </section>

    @if (! in_array($order->order_status, [\App\Models\Order::STATUS_COMPLETED, 'selesai'], true))
        <section class="admin-order-detail-panel admin-order-status-panel" aria-labelledby="order-status-title">
            <div class="admin-detail-panel-heading">
                <div>
                    <h2 id="order-status-title">Perbarui Status Pesanan</h2>
                    <p>Status pembayaran dikelola terpisah dari status pemrosesan pesanan.</p>
                </div>
            </div>
            @if ($availableTransitions === [])
                <p class="admin-no-transitions">Tidak ada perubahan status yang tersedia untuk pesanan ini.</p>
            @else
                <div class="admin-order-transition-actions">
                    @foreach ($availableTransitions as $status)
                        <form
                            method="POST"
                            action="{{ route('admin.orders.update', $order) }}"
                            @if ($status === \App\Models\Order::STATUS_CANCELLED) data-confirm-cancel @endif
                        >
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="order_status" value="{{ $status }}">
                            <button
                                class="admin-button {{ $status === \App\Models\Order::STATUS_CANCELLED ? 'admin-button-danger' : 'admin-button-primary' }}"
                                type="submit"
                                @disabled($status === \App\Models\Order::STATUS_COMPLETED && $order->payment_status !== \App\Models\Order::PAYMENT_STATUS_PAID)
                            >{{ $status === \App\Models\Order::STATUS_CANCELLED ? 'Batalkan Pesanan' : 'Ubah ke '.$orderStatusLabels[$status] }}</button>
                        </form>
                    @endforeach
                </div>
                @if (in_array(\App\Models\Order::STATUS_CANCELLED, $availableTransitions, true) && $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PAID)
                    <p class="admin-payment-note">Pembatalan tidak mengubah status pembayaran; pembayaran yang sudah diterima perlu ditangani secara terpisah.</p>
                @endif
            @endif
        </section>
    @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-confirm-cancel]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm('Batalkan pesanan ini dan kembalikan stok?')) {
                    event.preventDefault();
                }
            });
        });

        (() => {
            const copyButtons = document.querySelectorAll('[data-copy-qris-url]');
            if (copyButtons.length === 0) {
                return;
            }

            let toastEl = null;
            let toastTimer = null;

            function showToast(message) {
                if (!toastEl) {
                    toastEl = document.createElement('div');
                    toastEl.className = 'admin-copy-toast';
                    toastEl.setAttribute('role', 'status');
                    toastEl.setAttribute('aria-live', 'polite');
                    document.body.appendChild(toastEl);
                }

                toastEl.textContent = message;
                toastEl.classList.add('is-visible');

                if (toastTimer !== null) {
                    window.clearTimeout(toastTimer);
                }

                toastTimer = window.setTimeout(() => {
                    toastEl.classList.remove('is-visible');
                    toastTimer = null;
                }, 2800);
            }

            async function copyText(text) {
                if (window.isSecureContext && navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                    await navigator.clipboard.writeText(text);
                    return;
                }

                const textarea = document.createElement('textarea');
                textarea.value = text;
                textarea.setAttribute('readonly', '');
                textarea.style.position = 'fixed';
                textarea.style.top = '-9999px';
                textarea.style.left = '-9999px';
                document.body.appendChild(textarea);
                textarea.select();

                const copied = document.execCommand('copy');
                document.body.removeChild(textarea);

                if (!copied) {
                    throw new Error('Copy failed');
                }
            }

            copyButtons.forEach((button) => {
                const defaultLabel = button.textContent.trim();
                let labelTimer = null;

                button.addEventListener('click', async () => {
                    const qrisUrl = button.dataset.copyQrisUrl;
                    if (!qrisUrl) {
                        return;
                    }

                    try {
                        await copyText(qrisUrl);
                        button.textContent = 'URL Tersalin!';
                        showToast('URL QR Simulator berhasil disalin ke clipboard.');

                        if (labelTimer !== null) {
                            window.clearTimeout(labelTimer);
                        }

                        labelTimer = window.setTimeout(() => {
                            button.textContent = defaultLabel;
                            labelTimer = null;
                        }, 2000);
                    } catch {
                        showToast('Gagal menyalin URL QR Simulator.');
                    }
                });
            });
        })();
    </script>
@endpush
