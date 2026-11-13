@extends('layouts.admin')

@section('title', 'Kelola Pesanan — Dapur Unda')

@php
    $orderStatusLabels = [
        \App\Models\Order::STATUS_AWAITING_PAYMENT => 'Menunggu Pembayaran',
        \App\Models\Order::STATUS_AWAITING_PROCESSING => 'Menunggu Diproses',
        \App\Models\Order::STATUS_PACKAGED => 'Dikemas',
        \App\Models\Order::STATUS_READY_FOR_PICKUP => 'Siap Diambil',
        \App\Models\Order::STATUS_COMPLETED => 'Selesai',
        \App\Models\Order::STATUS_CANCELLED => 'Dibatalkan',
    ];
    $paymentMethodLabels = [
        'qris' => 'QRIS',
        'bri_va' => 'Transfer BRI',
        'cash' => 'Tunai di Toko',
    ];
    $paymentStatusLabels = [
        \App\Models\Order::PAYMENT_STATUS_UNPAID => 'Belum Dibayar',
        \App\Models\Order::PAYMENT_STATUS_PENDING => 'Menunggu Pembayaran',
        \App\Models\Order::PAYMENT_STATUS_PAID => 'Lunas',
        \App\Models\Order::PAYMENT_STATUS_FAILED => 'Gagal',
        \App\Models\Order::PAYMENT_STATUS_EXPIRED => 'Kedaluwarsa',
        \App\Models\Order::PAYMENT_STATUS_REFUNDED => 'Dikembalikan',
    ];
@endphp

@section('content')
    <div class="admin-page-heading admin-order-page-heading">
        <div>
            <h1>Kelola Pesanan</h1>
            <p>Kelola alur pemrosesan pesanan pelanggan dari pesanan masuk hingga selesai diambil di outlet secara real-time.</p>
        </div>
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

    <nav class="admin-order-tabs" aria-label="Filter status pesanan">
        @foreach ($statusTabs as $tab)
            <a
                class="admin-order-tab {{ $selectedStatus === $tab['status'] ? 'is-selected' : '' }}"
                href="{{ route('admin.orders.index', array_filter([
                    'status' => $tab['status'],
                    'payment_method' => $selectedPaymentMethod,
                    'date' => $selectedDate,
                    'search' => $search,
                ], fn ($value) => $value !== null && $value !== '')) }}"
                @if ($selectedStatus === $tab['status']) aria-current="page" @endif
            >
                {{ $tab['label'] }}
                <span>{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </nav>

    <section class="admin-order-filter-panel" aria-label="Pencarian dan filter pesanan">
        <form class="admin-order-filter-form" method="GET" action="{{ route('admin.orders.index') }}">
            @if ($selectedStatus)
                <input type="hidden" name="status" value="{{ $selectedStatus }}">
            @endif
            <label class="admin-search-field admin-order-search-field">
                <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                <input type="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Cari No. Pesanan, nama pelanggan, atau WhatsApp..." aria-label="Cari nomor pesanan, nama pelanggan, atau WhatsApp">
            </label>
            <label class="admin-order-select">
                <span class="sr-only">Metode pembayaran</span>
                <select name="payment_method" aria-label="Filter metode pembayaran">
                    <option value="">Semua Metode Pembayaran</option>
                    @foreach ($paymentMethodLabels as $method => $label)
                        <option value="{{ $method }}" @selected($selectedPaymentMethod === $method)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="admin-order-date">
                <span class="sr-only">Tanggal pesanan</span>
                <input type="date" name="date" value="{{ $selectedDate }}" aria-label="Filter tanggal pesanan">
            </label>
            <button class="admin-button admin-button-muted" type="submit">Terapkan Filter</button>
        </form>
    </section>

    <section class="admin-order-table-panel" aria-labelledby="order-queue-title">
        <div class="admin-order-table-heading">
            <div>
                <h2 id="order-queue-title">Daftar Antrean Pesanan</h2>
                <p>Periksa rincian dan perbarui status sesuai tahap pesanan di toko.</p>
            </div>
            <span>Menampilkan {{ $orders->count() }} dari {{ $orders->total() }} pesanan</span>
        </div>

        @if ($orders->isEmpty())
            <div class="admin-empty-state">
                <h3>Pesanan tidak ditemukan</h3>
                <p>Coba ubah pencarian atau filter yang digunakan.</p>
            </div>
        @else
            <div class="admin-order-table-scroll">
                <table class="admin-order-table">
                    <thead>
                        <tr>
                            <th scope="col">No. Pesanan</th>
                            <th scope="col">Pelanggan &amp; Kontak</th>
                            <th scope="col">Waktu</th>
                            <th scope="col">Produk</th>
                            <th scope="col">Total</th>
                            <th scope="col">Metode &amp; Bayar</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php
                                $statusClass = match ($order->order_status) {
                                    \App\Models\Order::STATUS_AWAITING_PAYMENT,
                                    \App\Models\Order::STATUS_AWAITING_PROCESSING => 'is-pending',
                                    \App\Models\Order::STATUS_PACKAGED => 'is-packaged',
                                    \App\Models\Order::STATUS_READY_FOR_PICKUP => 'is-ready',
                                    \App\Models\Order::STATUS_COMPLETED => 'is-completed',
                                    default => 'is-cancelled',
                                };
                                $nextStatus = collect($orderStatusLabels)
                                    ->keys()
                                    ->first(fn ($status) => in_array($status, match ($order->order_status) {
                                        \App\Models\Order::STATUS_AWAITING_PROCESSING => [\App\Models\Order::STATUS_PACKAGED, \App\Models\Order::STATUS_CANCELLED],
                                        \App\Models\Order::STATUS_AWAITING_PAYMENT => [\App\Models\Order::STATUS_CANCELLED],
                                        \App\Models\Order::STATUS_PACKAGED => [\App\Models\Order::STATUS_READY_FOR_PICKUP, \App\Models\Order::STATUS_CANCELLED],
                                        \App\Models\Order::STATUS_READY_FOR_PICKUP => [\App\Models\Order::STATUS_COMPLETED, \App\Models\Order::STATUS_CANCELLED],
                                        default => [],
                                    }, true)
                                        && $status !== \App\Models\Order::STATUS_CANCELLED
                                        && ! (
                                            $status === \App\Models\Order::STATUS_COMPLETED
                                            && $order->payment_status !== \App\Models\Order::PAYMENT_STATUS_PAID
                                        ));
                            @endphp
                            <tr>
                                <td>
                                    <a class="admin-order-number" href="{{ route('admin.orders.show', $order) }}">
                                        #ORD-{{ $order->created_at->timezone('Asia/Jakarta')->format('Ym') }}-{{ str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) }}
                                    </a>
                                    <small class="admin-order-pickup-label">Pickup Toko</small>
                                </td>
                                <td>
                                    <strong class="admin-order-customer">{{ $order->customer_name }}</strong>
                                    <a class="admin-order-whatsapp" href="https://wa.me/{{ ltrim(preg_replace('/\D+/', '', $order->customer_whatsapp), '0') }}" target="_blank" rel="noopener noreferrer">
                                        {{ $order->customer_whatsapp }}
                                    </a>
                                </td>
                                <td class="admin-order-time">
                                    <strong>{{ $order->created_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</strong>
                                    <small>{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y') }}</small>
                                </td>
                                <td>
                                    <span class="admin-order-items-count">{{ $order->items->count() }} produk</span>
                                    <small class="admin-order-item-preview">
                                        {{ $order->items->take(2)->map(fn ($item) => $item->quantity.'x '.$item->product_name)->implode(', ') }}
                                        @if ($order->items->count() > 2)
                                            , +{{ $order->items->count() - 2 }} lainnya
                                        @endif
                                    </small>
                                </td>
                                <td class="admin-order-total">
                                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                    <small>Tanpa PPN</small>
                                </td>
                                <td>
                                    <span class="admin-order-payment-method">{{ $paymentMethodLabels[$order->payment_method] }}</span>
                                    <span class="admin-payment-badge {{ $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PAID ? 'is-paid' : 'is-unpaid' }}">
                                        {{ $paymentStatusLabels[$order->payment_status] }}
                                    </span>
                                </td>
                                <td><span class="admin-order-status {{ $statusClass }}">{{ $orderStatusLabels[$order->order_status] }}</span></td>
                                <td>
                                    <div class="admin-order-quick-actions">
                                        @if ($nextStatus)
                                            <form method="POST" action="{{ route('admin.orders.update', $order) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="order_status" value="{{ $nextStatus }}">
                                                <button class="admin-button admin-order-action-button" type="submit">{{ $orderStatusLabels[$nextStatus] }}</button>
                                            </form>
                                        @endif
                                        @if (
                                            $order->payment_method === 'cash'
                                            && $order->order_status === \App\Models\Order::STATUS_READY_FOR_PICKUP
                                            && $order->payment_status === \App\Models\Order::PAYMENT_STATUS_UNPAID
                                        )
                                            <form method="POST" action="{{ route('admin.orders.cash-payment', $order) }}">
                                                @csrf
                                                <button class="admin-button admin-order-action-button is-payment" type="submit">Tandai Lunas</button>
                                            </form>
                                        @endif
                                        <a class="admin-order-detail-link" href="{{ route('admin.orders.show', $order) }}">Lihat Rincian</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="admin-pagination">
                <p>Menampilkan {{ $orders->firstItem() }}–{{ $orders->lastItem() }} dari {{ $orders->total() }} antrean</p>
                {{ $orders->links() }}
            </div>
        @endif
    </section>
@endsection
