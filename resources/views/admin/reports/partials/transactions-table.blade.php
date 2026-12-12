<section class="admin-report-table-panel" aria-labelledby="report-table-title">
    <div class="admin-report-table-heading">
        <div>
            <h2 id="report-table-title">Rincian Transaksi Penjualan</h2>
            <p>Klik baris transaksi untuk melihat rincian lengkap pesanan di Toko Dapur Unda.</p>
        </div>
        <div class="admin-report-table-badges">
            <span>{{ number_format($transactionCount) }} Transaksi</span>
            <span>Total: Rp {{ number_format($totalRevenue, 0, ',', '.') }}</span>
        </div>
    </div>

    @if ($orders->isEmpty())
        <div class="admin-empty-state">
            <h3>Belum ada transaksi pada periode ini</h3>
            <p>Coba pilih rentang tanggal lain atau ubah filter metode pembayaran.</p>
        </div>
    @else
        <div class="admin-report-table-scroll">
            <table class="admin-report-table">
                <colgroup>
                    <col style="width: 16%;">
                    <col style="width: 16%;">
                    <col style="width: 18%;">
                    <col style="width: 22%;">
                    <col style="width: 14%;">
                    <col style="width: 14%;">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">No. Pesanan</th>
                        <th scope="col">Tanggal &amp; Waktu</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Item Terjual</th>
                        <th scope="col">Metode Bayar</th>
                        <th scope="col">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        @php
                            $createdAtWib = $order->created_at->timezone('Asia/Jakarta');
                            $orderCode = '#ORD-'.$createdAtWib->format('Ym').'-'.str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
                            $methodBadgeClass = match ($order->payment_method) {
                                'qris' => 'is-qris',
                                'bri_va' => 'is-bri-va',
                                default => 'is-cash',
                            };
                            $totalQty = (int) $order->items->sum('quantity');
                        @endphp
                        <tr
                            class="du-report-row-clickable"
                            data-href="{{ route('admin.orders.show', $order) }}"
                            tabindex="0"
                        >
                            <td>
                                <a class="admin-report-order-number" href="{{ route('admin.orders.show', $order) }}">
                                    {{ $orderCode }}
                                </a>
                            </td>
                            <td class="admin-report-time">
                                <strong>{{ $createdAtWib->format('d M Y') }}</strong>
                                <small>{{ $createdAtWib->format('H:i') }} WIB</small>
                            </td>
                            <td>
                                <strong class="admin-report-customer">{{ $order->customer_name }}</strong>
                                <small class="admin-report-contact">{{ $order->customer_whatsapp }}</small>
                            </td>
                            <td>
                                <span class="admin-report-items-count">{{ number_format($totalQty) }} pcs ({{ $order->items->count() }} menu)</span>
                                <small class="admin-report-item-preview">
                                    {{ $order->items->take(2)->map(fn ($item) => $item->quantity.'x '.(filled($item->product_name) ? $item->product_name : ($item->product?->name ?? 'Produk Dihapus')))->implode(', ') }}
                                    @if ($order->items->count() > 2)
                                        , +{{ $order->items->count() - 2 }} lainnya
                                    @endif
                                </small>
                            </td>
                            <td>
                                <x-payment-logo :method="$order->payment_method" size="sm" />
                            </td>
                            <td class="admin-report-total">
                                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $orders->withQueryString()->links('vendor.pagination.dapur-unda', ['itemLabel' => 'transaksi']) }}
    @endif
</section>
