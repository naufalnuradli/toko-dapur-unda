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
                <colgroup>
                    <col style="width: 13%;">
                    <col style="width: 14%;">
                    <col style="width: 9%;">
                    <col style="width: 13%;">
                    <col style="width: 10%;">
                    <col style="width: 16%;">
                    <col style="width: 15%;">
                    <col style="width: 10%;">
                </colgroup>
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
                            $hasQuickAction = $nextStatus !== null
                                || (
                                    $order->payment_method === 'cash'
                                    && $order->order_status === \App\Models\Order::STATUS_READY_FOR_PICKUP
                                    && $order->payment_status === \App\Models\Order::PAYMENT_STATUS_UNPAID
                                );
                        @endphp
                        <tr class="du-order-row-clickable" data-href="{{ route('admin.orders.show', $order) }}" tabindex="0">
                            <td>
                                <a class="admin-order-number" href="{{ route('admin.orders.show', $order) }}">
                                    #ORD-{{ $order->created_at->timezone('Asia/Jakarta')->format('Ym') }}-{{ str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) }}
                                </a>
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
                                    {{ $order->items->take(2)->map(fn ($item) => $item->quantity.'x '.(filled($item->product_name) ? $item->product_name : ($item->product?->name ?? 'Produk Dihapus')))->implode(', ') }}
                                    @if ($order->items->count() > 2)
                                        , +{{ $order->items->count() - 2 }} lainnya
                                    @endif
                                </small>
                            </td>
                            <td class="admin-order-total">
                                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                            </td>
                            <td>
                                <div class="admin-order-payment-method"><x-payment-logo :method="$order->payment_method" size="sm" /></div>
                                <span class="admin-payment-badge {{ $paymentBadgeClass }}">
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
                                    @if (! $hasQuickAction)
                                        <span class="admin-order-no-action" aria-label="Tidak ada aksi lanjutan">-</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $orders->withQueryString()->links('vendor.pagination.dapur-unda') }}
    @endif
</section>
