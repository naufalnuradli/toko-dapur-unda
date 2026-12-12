@extends('layouts.admin')

@section('title', 'Dashboard Ringkasan — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
@endpush

@php
    $paymentMethodLabels = [
        'qris' => 'QRIS',
        'bri_va' => 'Transfer BRI',
        'cash' => 'Tunai',
    ];
    $paymentStatusLabels = [
        \App\Models\Order::PAYMENT_STATUS_UNPAID => 'Belum Dibayar',
        \App\Models\Order::PAYMENT_STATUS_PENDING => 'Menunggu Pembayaran',
        \App\Models\Order::PAYMENT_STATUS_PAID => 'Dibayar',
        \App\Models\Order::PAYMENT_STATUS_FAILED => 'Gagal',
        \App\Models\Order::PAYMENT_STATUS_EXPIRED => 'Kedaluwarsa',
        \App\Models\Order::PAYMENT_STATUS_REFUNDED => 'Dikembalikan',
    ];
@endphp

@section('content')
    <div class="admin-page-heading admin-dashboard-heading">
        <div>
            <h1>Dashboard Ringkasan Operasional</h1>
            <p>Pantau penjualan pesanan, status pemrosesan, dan ketersediaan stok outlet.</p>
        </div>
        <span class="admin-dashboard-date">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span>{{ $todayLabel }} · WIB</span>
        </span>
    </div>

    @if (session('warning'))
        <p class="admin-alert admin-alert-warning" role="alert">{{ session('warning') }}</p>
    @endif

    <section class="admin-dashboard-metrics" aria-label="Ringkasan penjualan dan pesanan">
        <a
            class="admin-dashboard-metric admin-dashboard-metric-shortcut"
            href="{{ route('admin.reports.index', ['period' => 'today']) }}"
            aria-label="Buka Laporan Penjualan Hari Ini"
        >
            <div class="admin-dashboard-metric-copy">
                <span class="admin-dashboard-eyebrow">Total Penjualan Hari Ini</span>
                <strong class="admin-dashboard-sales">Rp {{ number_format($salesAmount, 0, ',', '.') }}</strong>
                <span class="admin-dashboard-metric-note">{{ number_format($paidOrderCount) }} pesanan dibayar · Rata-rata Rp {{ number_format($averagePaidOrder, 0, ',', '.') }}/nota</span>
            </div>
            <span class="admin-dashboard-metric-icon" aria-hidden="true">
                <svg class="admin-dashboard-metric-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"></polyline>
                    <polyline points="16 7 22 7 22 13"></polyline>
                </svg>
            </span>
            <div class="admin-dashboard-metric-footer admin-dashboard-metric-shortcut-footer">
                <span class="admin-dashboard-shortcut-cta">Lihat Laporan Hari Ini →</span>
            </div>
        </a>

        <a
            class="admin-dashboard-metric admin-dashboard-metric-shortcut"
            href="{{ route('admin.reports.index', ['period' => 'today', 'payment_method' => 'online']) }}"
            aria-label="Lihat Rincian Transaksi Pembayaran Online Hari Ini"
        >
            <div class="admin-dashboard-metric-copy">
                <span class="admin-dashboard-eyebrow">Pembayaran Online</span>
                <strong>{{ number_format($onlinePaymentCount) }} <small>Transaksi</small></strong>
                <span class="admin-dashboard-metric-note">QRIS &amp; Transfer BRI · Pesanan dibayar hari ini</span>
            </div>
            <span class="admin-dashboard-metric-icon" aria-hidden="true">
                <svg class="admin-dashboard-metric-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                    <line x1="2" y1="10" x2="22" y2="10"></line>
                </svg>
            </span>
            <div class="admin-dashboard-metric-footer admin-dashboard-metric-shortcut-footer">
                <span class="admin-dashboard-shortcut-cta">Rincian Transaksi Online →</span>
            </div>
        </a>

        <a
            class="admin-dashboard-metric admin-dashboard-metric-shortcut"
            href="{{ route('admin.reports.index', ['period' => 'today', 'payment_method' => 'cash']) }}"
            aria-label="Lihat Rincian Transaksi Pembayaran Tunai Hari Ini"
        >
            <div class="admin-dashboard-metric-copy">
                <span class="admin-dashboard-eyebrow">Pembayaran Tunai</span>
                <strong>{{ number_format($cashPaymentCount) }} <small>Transaksi</small></strong>
                <span class="admin-dashboard-metric-note">Dikonfirmasi admin · Pesanan dibayar hari ini</span>
            </div>
            <span class="admin-dashboard-metric-icon" aria-hidden="true">
                <svg class="admin-dashboard-metric-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                    <circle cx="12" cy="12" r="2"></circle>
                    <path d="M6 12h.01M18 12h.01"></path>
                </svg>
            </span>
            <div class="admin-dashboard-metric-footer admin-dashboard-metric-shortcut-footer">
                <span class="admin-dashboard-shortcut-cta">Rincian Transaksi Tunai →</span>
            </div>
        </a>

        <a
            class="admin-dashboard-metric admin-dashboard-metric-shortcut is-highlight"
            href="{{ route('admin.orders.index', ['status' => \App\Models\Order::STATUS_READY_FOR_PICKUP]) }}"
            aria-label="Lihat Antrean Pesanan Siap Diambil di Outlet"
        >
            <div class="admin-dashboard-metric-copy">
                <span class="admin-dashboard-eyebrow">Siap Diambil di Outlet</span>
                <strong>{{ number_format($readyForPickupToday) }} <small>Pesanan</small></strong>
                <span class="admin-dashboard-metric-note">Jadwal pengambilan hari ini</span>
            </div>
            <span class="admin-dashboard-metric-icon" aria-hidden="true">
                <svg class="admin-dashboard-metric-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                    <path d="M3 6h18"></path>
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
            </span>
            <div class="admin-dashboard-metric-footer admin-dashboard-metric-shortcut-footer">
                <span class="admin-dashboard-shortcut-cta">Lihat Antrean Siap Diambil →</span>
            </div>
        </a>
    </section>

    <section class="admin-dashboard-pipeline" aria-labelledby="dashboard-pipeline-title">
        <div class="admin-dashboard-section-heading">
            <div>
                <span class="admin-dashboard-eyebrow">Alur Pemrosesan Pesanan</span>
                <h2 id="dashboard-pipeline-title">Pipeline Pesanan Hari Ini</h2>
            </div>
            <span class="admin-dashboard-pipeline-total">Total alur: {{ number_format($pipelineOrderCount) }} pesanan</span>
        </div>

        <div class="admin-dashboard-pipeline-grid">
            @foreach ($pipeline as $stage)
                @php
                    $progress = $pipelineOrderCount > 0
                        ? min(100, (int) round($stage['count'] / $pipelineOrderCount * 100))
                        : 0;
                @endphp
                <a
                    class="admin-dashboard-stage admin-dashboard-stage-shortcut {{ $stage['class'] }}"
                    href="{{ route('admin.orders.index', array_filter([
                        'status' => $stage['status'],
                        'date' => $stage['date'] ?? null,
                    ], fn ($value) => $value !== null && $value !== '')) }}"
                    aria-label="{{ $stage['label'] }} — {{ $stage['cta'] }}"
                >
                    <div class="admin-dashboard-stage-heading">
                        <span>{{ $loop->iteration }}. {{ $stage['label'] }}</span>
                        <strong>{{ number_format($stage['count']) }}</strong>
                    </div>
                    <p>{{ $stage['description'] }}</p>
                    <div class="admin-dashboard-progress" role="progressbar" aria-label="{{ $stage['label'] }}"
                        aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}">
                        <span style="width: {{ $progress }}%"></span>
                    </div>
                    <span class="admin-dashboard-stage-cta">{{ $stage['cta'] }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="admin-dashboard-lower-grid">
        <section class="admin-dashboard-panel admin-dashboard-orders-panel" aria-labelledby="dashboard-orders-title">
            <div class="admin-dashboard-panel-heading">
                <div>
                    <h2 id="dashboard-orders-title">Pesanan Masuk Terbaru</h2>
                    <p>Prioritaskan pesanan online yang sudah dibayar; status pembayaran tetap terpisah dari proses pesanan.
                    </p>
                </div>
                <a class="admin-dashboard-panel-action"
                    href="{{ route('admin.orders.index', ['status' => \App\Models\Order::STATUS_AWAITING_PROCESSING]) }}">
                    Lihat antrean
                    <img src="{{ asset('images/admin/dashboard/arrow-right.svg') }}" alt="" loading="lazy" decoding="async">
                </a>
            </div>

            @if ($attentionOrders->isEmpty())
                <div class="admin-dashboard-empty">
                    <h3>Tidak ada pesanan baru</h3>
                    <p>Pesanan yang menunggu diproses akan muncul di sini.</p>
                </div>
            @else
                <div class="admin-dashboard-table-wrap">
                    <table class="admin-dashboard-order-table">
                        <thead>
                            <tr>
                                <th scope="col">No. Pesanan</th>
                                <th scope="col">Pelanggan</th>
                                <th scope="col">Waktu</th>
                                <th scope="col">Rincian Roti</th>
                                <th scope="col">Total</th>
                                <th scope="col">Metode</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attentionOrders as $order)
                                            <tr>
                                                <td>
                                                    <a class="admin-dashboard-order-number" href="{{ route('admin.orders.show', $order) }}">
                                                        #ORD-{{ $order->created_at->timezone('Asia/Jakarta')->format('Ym') }}-{{ str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) }}
                                                    </a>
                                                </td>
                                                <td>
                                                    <strong>{{ $order->customer_name }}</strong>
                                                    <span class="admin-dashboard-order-contact">{{ $order->customer_whatsapp }}</span>
                                                </td>
                                                <td>{{ $order->created_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</td>
                                                <td>
                                                    {{ $order->items->take(2)->map(fn($item) => $item->quantity . 'x ' . $item->product_name)->implode(', ') }}
                                                    @if ($order->items->count() > 2)
                                                        <span class="admin-dashboard-order-contact">+{{ $order->items->count() - 2 }} lainnya</span>
                                                    @endif
                                                </td>
                                                <td class="admin-dashboard-order-total">Rp
                                                    {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                                                <td>
                                                    <div class="admin-dashboard-method"><x-payment-logo :method="$order->payment_method" size="sm" /></div>
                                                    <span
                                                        class="admin-dashboard-payment-state {{ $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PAID ? 'is-paid' : '' }}">
                                                        {{ $paymentStatusLabels[$order->payment_status] }}
                                                    </span>
                                                </td>
                                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <a class="admin-dashboard-all-orders" href="{{ route('admin.orders.index') }}">
                Buka seluruh antrean pesanan
                <img src="{{ asset('images/admin/dashboard/arrow-right.svg') }}" alt="" loading="lazy" decoding="async">
            </a>
        </section>

        <aside class="admin-dashboard-panel admin-dashboard-stock-panel" aria-labelledby="dashboard-stock-title">
            <div class="admin-dashboard-panel-heading">
                <div>
                    <h2 id="dashboard-stock-title">
                        <img src="{{ asset('images/admin/dashboard/stock-alert.svg') }}" alt="" loading="lazy" decoding="async">
                        Peringatan Stok di Rak
                    </h2>
                    <p>{{ number_format($lowStockCount) }} produk tersisa kurang dari 5 pcs.</p>
                </div>
            </div>

            @if ($lowStockProducts->isEmpty())
                <div class="admin-dashboard-empty admin-dashboard-stock-empty">
                    <h3>Stok aman</h3>
                    <p>Tidak ada produk dengan stok menipis.</p>
                </div>
            @else
                <ul class="admin-dashboard-stock-list">
                    @foreach ($lowStockProducts as $product)
                        <li>
                            <span>
                                <strong>{{ $product->name }}</strong>
                                <small>{{ $product->category }}</small>
                            </span>
                            <b>Sisa {{ number_format($product->stock) }} pcs</b>
                        </li>
                    @endforeach
                </ul>
            @endif

            <a class="admin-dashboard-stock-action" href="{{ route('admin.products.index', ['stock_status' => 'low']) }}">
                Kelola seluruh stok
                <img src="{{ asset('images/admin/dashboard/arrow-right.svg') }}" alt="" loading="lazy" decoding="async">
            </a>
        </aside>
    </div>
@endsection