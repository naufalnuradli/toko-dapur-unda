@extends('layouts.admin')

@section('title', 'Dashboard Ringkasan — Dapur Unda')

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
        <span class="admin-dashboard-date">{{ $todayLabel }} · WIB</span>
    </div>

    <section class="admin-dashboard-metrics" aria-label="Ringkasan penjualan dan pesanan">
        <article class="admin-dashboard-metric">
            <div class="admin-dashboard-metric-copy">
                <span class="admin-dashboard-eyebrow">Total Penjualan Hari Ini</span>
                <strong class="admin-dashboard-sales">Rp {{ number_format($salesAmount, 0, ',', '.') }}</strong>
                <span class="admin-dashboard-metric-note">{{ number_format($paidOrderCount) }} pesanan dibayar</span>
            </div>
            <span class="admin-dashboard-metric-icon">
                <img src="{{ asset('images/admin/dashboard/sales.svg') }}" alt="">
            </span>
            <div class="admin-dashboard-metric-footer">
                <span>Rata-rata Rp {{ number_format($averagePaidOrder, 0, ',', '.') }}/nota</span>
                <img src="{{ asset('images/admin/dashboard/sales-trend.svg') }}" alt="">
            </div>
        </article>

        <article class="admin-dashboard-metric">
            <div class="admin-dashboard-metric-copy">
                <span class="admin-dashboard-eyebrow">Pembayaran Online</span>
                <strong>{{ number_format($onlinePaymentCount) }} <small>Transaksi</small></strong>
                <span class="admin-dashboard-metric-note">QRIS &amp; Transfer BRI</span>
            </div>
            <span class="admin-dashboard-metric-icon">
                <img src="{{ asset('images/admin/dashboard/online-payment.svg') }}" alt="">
            </span>
            <div class="admin-dashboard-metric-footer">
                <span>Pesanan hari ini berstatus dibayar</span>
                <img src="{{ asset('images/admin/dashboard/online-status.svg') }}" alt="">
            </div>
        </article>

        <article class="admin-dashboard-metric">
            <div class="admin-dashboard-metric-copy">
                <span class="admin-dashboard-eyebrow">Pembayaran Tunai</span>
                <strong>{{ number_format($cashPaymentCount) }} <small>Transaksi</small></strong>
                <span class="admin-dashboard-metric-note">Dikonfirmasi admin</span>
            </div>
            <span class="admin-dashboard-metric-icon">
                <img src="{{ asset('images/admin/dashboard/cash-payment.svg') }}" alt="">
            </span>
            <div class="admin-dashboard-metric-footer">
                <span>Pesanan hari ini berstatus dibayar</span>
                <img src="{{ asset('images/admin/dashboard/cash-summary.svg') }}" alt="">
            </div>
        </article>

        <article class="admin-dashboard-metric is-highlight">
            <div class="admin-dashboard-metric-copy">
                <span class="admin-dashboard-eyebrow">Siap Diambil di Outlet</span>
                <strong>{{ number_format($readyForPickupToday) }} <small>Pesanan</small></strong>
                <span class="admin-dashboard-metric-note">Jadwal pengambilan hari ini</span>
            </div>
            <span class="admin-dashboard-metric-icon is-dark">
                <img src="{{ asset('images/admin/dashboard/pickup-bag.svg') }}" alt="">
            </span>
            <a class="admin-dashboard-metric-link" href="{{ route('admin.orders.index', ['status' => \App\Models\Order::STATUS_READY_FOR_PICKUP]) }}">
                Buka antrean siap diambil
                <img src="{{ asset('images/admin/dashboard/pickup-link.svg') }}" alt="">
            </a>
        </article>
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
                <article class="admin-dashboard-stage {{ $stage['class'] }}">
                    <div class="admin-dashboard-stage-heading">
                        <span>{{ $loop->iteration }}. {{ $stage['label'] }}</span>
                        <strong>{{ number_format($stage['count']) }}</strong>
                    </div>
                    <p>{{ $stage['description'] }}</p>
                    <div class="admin-dashboard-progress" role="progressbar" aria-label="{{ $stage['label'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}">
                        <span style="width: {{ $progress }}%"></span>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <div class="admin-dashboard-lower-grid">
        <section class="admin-dashboard-panel admin-dashboard-orders-panel" aria-labelledby="dashboard-orders-title">
            <div class="admin-dashboard-panel-heading">
                <div>
                    <span class="admin-dashboard-heading-dot" aria-hidden="true"></span>
                    <h2 id="dashboard-orders-title">Pesanan Masuk Terbaru</h2>
                    <p>Prioritaskan pesanan online yang sudah dibayar; status pembayaran tetap terpisah dari proses pesanan.</p>
                </div>
                <a class="admin-dashboard-panel-action" href="{{ route('admin.orders.index', ['status' => \App\Models\Order::STATUS_AWAITING_PROCESSING]) }}">
                    Lihat antrean
                    <img src="{{ asset('images/admin/dashboard/arrow-right.svg') }}" alt="">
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
                                        {{ $order->items->take(2)->map(fn ($item) => $item->quantity.'x '.$item->product_name)->implode(', ') }}
                                        @if ($order->items->count() > 2)
                                            <span class="admin-dashboard-order-contact">+{{ $order->items->count() - 2 }} lainnya</span>
                                        @endif
                                    </td>
                                    <td class="admin-dashboard-order-total">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="admin-dashboard-method">
                                            <img
                                                src="{{ asset('images/admin/dashboard/'.match ($order->payment_method) {
                                                    'qris' => 'method-qris.svg',
                                                    'bri_va' => 'method-transfer.svg',
                                                    default => 'method-cash.svg',
                                                }) }}"
                                                alt=""
                                            >
                                            {{ $paymentMethodLabels[$order->payment_method] }}
                                        </span>
                                        <span class="admin-dashboard-payment-state {{ $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PAID ? 'is-paid' : '' }}">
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
                <img src="{{ asset('images/admin/dashboard/arrow-right.svg') }}" alt="">
            </a>
        </section>

        <aside class="admin-dashboard-panel admin-dashboard-stock-panel" aria-labelledby="dashboard-stock-title">
            <div class="admin-dashboard-panel-heading">
                <div>
                    <h2 id="dashboard-stock-title">
                        <img src="{{ asset('images/admin/dashboard/stock-alert.svg') }}" alt="">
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
                <img src="{{ asset('images/admin/dashboard/arrow-right.svg') }}" alt="">
            </a>
        </aside>
    </div>
@endsection
