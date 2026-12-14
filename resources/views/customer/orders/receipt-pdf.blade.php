<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Struk Pesanan #{{ $order->id }} - Toko Dapur Unda</title>
    <style>
        @page {
            size: a5 portrait;
            margin: 11mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            font-size: 9.5px;
            line-height: 1.45;
            color: #271811;
            background-color: #ffffff;
        }

        .receipt-container {
            width: 100%;
            max-width: 520px;
            margin: 0 auto;
        }

        .top-accent-bar {
            height: 4px;
            background-color: #7f2500;
            margin-bottom: 12px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .header-left {
            width: 56%;
            vertical-align: top;
            padding-right: 10px;
        }

        .brand-lockup {
            width: 100%;
            border-collapse: collapse;
        }

        .brand-logo-cell {
            width: 48px;
            vertical-align: top;
            padding-right: 8px;
        }

        .brand-logo-img {
            display: block;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #ffffff;
            border: 1px solid #edd2c7;
        }

        .header-right {
            width: 44%;
            vertical-align: top;
            text-align: right;
            padding-left: 8px;
        }

        .store-name {
            margin: 0 0 2px 0;
            font-size: 14px;
            font-weight: 700;
            color: #7f2500;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .store-tagline {
            margin: 0 0 5px 0;
            font-size: 8.5px;
            font-style: italic;
            color: #9f3c16;
        }

        .store-contact {
            margin: 0;
            font-size: 8px;
            line-height: 1.4;
            color: #57423b;
        }

        .doc-title {
            margin: 0 0 4px 0;
            font-size: 9.5px;
            font-weight: 700;
            color: #271811;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .order-number {
            margin: 0 0 3px 0;
            font-size: 13px;
            font-weight: 700;
            color: #7f2500;
        }

        .order-date {
            margin: 0;
            font-size: 8px;
            color: #57423b;
        }

        .header-divider {
            border-bottom: 1px solid #edd2c7;
            margin-bottom: 12px;
        }

        .info-card {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff8f6;
            border: 1px solid #edd2c7;
            border-radius: 5px;
            margin-bottom: 14px;
        }

        .info-card-cell {
            width: 50%;
            vertical-align: top;
            padding: 10px 12px;
        }

        .info-card-cell-left {
            border-right: 1px solid #edd2c7;
        }

        .info-row-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-row-table td {
            padding: 2.5px 0;
            vertical-align: top;
        }

        .info-label {
            font-size: 7.5px;
            text-transform: uppercase;
            letter-spacing: 0.35px;
            color: #57423b;
            display: block;
            margin-bottom: 1px;
        }

        .info-value {
            font-size: 9px;
            font-weight: 700;
            color: #271811;
            display: block;
            margin-bottom: 4px;
        }

        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            border-radius: 3px;
            margin-top: 2px;
        }

        .badge-paid {
            background-color: #e6f4ea;
            color: #137333;
            border: 1px solid #b7dfc3;
        }

        .badge-pending {
            background-color: #fff1eb;
            color: #9f3c16;
            border: 1px solid #edd2c7;
        }

        .badge-danger {
            background-color: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .items-table thead th {
            background-color: #7f2500;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: 700;
            text-align: left;
            padding: 7px 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .items-table thead th.text-center,
        .items-table tbody td.text-center {
            text-align: center;
        }

        .items-table thead th.text-right,
        .items-table tbody td.text-right {
            text-align: right;
        }

        .items-table tbody td {
            padding: 7px 8px;
            font-size: 9px;
            color: #271811;
            border-bottom: 1px solid #edd2c7;
            vertical-align: top;
        }

        .items-table tbody tr:last-child td {
            border-bottom: 1.5px solid #9f3c16;
        }

        .product-name {
            font-weight: 600;
            color: #271811;
        }

        .summary-outer-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }

        .summary-spacer {
            width: 44%;
            vertical-align: top;
        }

        .summary-box-cell {
            width: 56%;
            vertical-align: top;
        }

        .summary-inner-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff8f6;
            border: 1px solid #edd2c7;
            border-radius: 4px;
        }

        .summary-inner-table td {
            padding: 6px 10px;
            font-size: 9px;
            color: #57423b;
        }

        .summary-inner-table td.text-right {
            text-align: right;
            color: #271811;
            font-weight: 600;
        }

        .summary-total-row td {
            border-top: 1px solid #edd2c7;
            padding-top: 8px;
            padding-bottom: 8px;
            font-size: 10px;
            font-weight: 700;
            color: #271811;
        }

        .summary-total-row td.total-value {
            font-size: 13px;
            font-weight: 700;
            color: #7f2500;
            text-align: right;
        }

        .closing-note-box {
            background-color: #fff1eb;
            border: 1px solid #edd2c7;
            border-radius: 4px;
            padding: 9px 11px;
            text-align: center;
        }

        .closing-note-text {
            margin: 0 0 4px 0;
            font-size: 8.5px;
            color: #271811;
            line-height: 1.45;
        }

        .printed-at {
            margin: 0;
            font-size: 7.5px;
            color: #57423b;
        }
    </style>
</head>

<body>
    @php
        $customerName = filled($order->customer_name)
            ? $order->customer_name
            : ($order->user?->name ?? '-');

        $customerWhatsapp = filled($order->customer_whatsapp)
            ? $order->customer_whatsapp
            : ($order->user?->whatsapp ?? $order->user?->phone ?? '-');

        $paymentMethodRaw = strtolower((string) $order->payment_method);
        $isCashMethod = in_array($paymentMethodRaw, ['cash', 'tunai', 'cod', 'tunai_di_toko'], true);
        $paymentMethodLabel = match (true) {
            $paymentMethodRaw === 'qris' => 'QRIS',
            $paymentMethodRaw === 'bri_va' => 'BRI Virtual Account',
            $isCashMethod => 'Tunai',
            filled($order->payment_method) => ucwords(str_replace('_', ' ', (string) $order->payment_method)),
            default => '-',
        };

        $orderStatusLabel = match ($order->order_status) {
            \App\Models\Order::STATUS_COMPLETED => 'Selesai',
            \App\Models\Order::STATUS_READY_FOR_PICKUP => 'Siap Diambil',
            \App\Models\Order::STATUS_PACKAGED => 'Dikemas',
            \App\Models\Order::STATUS_AWAITING_PROCESSING => 'Diproses',
            \App\Models\Order::STATUS_AWAITING_PAYMENT => 'Menunggu Pembayaran',
            \App\Models\Order::STATUS_CANCELLED => 'Dibatalkan',
            default => filled($order->order_status)
                ? ucwords(str_replace('_', ' ', (string) $order->order_status))
                : '-',
        };

        $isPaid = $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PAID;
        $isDangerPayment = in_array($order->payment_status, [
            \App\Models\Order::PAYMENT_STATUS_EXPIRED,
            \App\Models\Order::PAYMENT_STATUS_FAILED,
            \App\Models\Order::PAYMENT_STATUS_REFUNDED,
        ], true);

        $paymentStatusLabel = match ($order->payment_status) {
            \App\Models\Order::PAYMENT_STATUS_PAID => 'LUNAS',
            \App\Models\Order::PAYMENT_STATUS_EXPIRED => 'KEDALUWARSA',
            \App\Models\Order::PAYMENT_STATUS_FAILED => 'GAGAL',
            \App\Models\Order::PAYMENT_STATUS_REFUNDED => 'DIKEMBALIKAN',
            default => 'BELUM LUNAS',
        };

        $paymentBadgeClass = match (true) {
            $isPaid => 'badge-paid',
            $isDangerPayment => 'badge-danger',
            default => 'badge-pending',
        };

        $transactionTime = $order->created_at
            ? $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB'
            : '-';

        $printedAt = now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB';

        $totalItems = (int) $order->items->sum('quantity');
        $itemsSubtotal = (int) $order->items->sum('subtotal');
        $grandTotal = (int) ($order->total_amount ?? $itemsSubtotal);

        $logoPath = public_path('images/dapurunda.webp');
        $logoSrc = is_file($logoPath) ? $logoPath : null;
    @endphp

    <div class="receipt-container">
        <div class="top-accent-bar"></div>

        <table class="header-table">
            <tr>
                <td class="header-left">
                    <table class="brand-lockup">
                        <tr>
                            @if ($logoSrc)
                                <td class="brand-logo-cell">
                                    <img src="{{ $logoSrc }}" alt="Dapur Unda Artisanal Bakery" class="brand-logo-img">
                                </td>
                            @endif
                            <td style="vertical-align: top;">
                                <h1 class="store-name">TOKO DAPUR UNDA</h1>
                                <p class="store-tagline">Roti Segar &amp; Hangat Setiap Hari</p>
                            </td>
                        </tr>
                    </table>
                    <p class="store-contact" style="margin-top: 4px;">
                        Jl. Raden Benggali No. 1, Perumahan Taman Sindang (Eks Pabrik Es),<br>
                        Kec. Sindang, Indramayu 45222<br>
                        WhatsApp: 0895-8063-15757
                    </p>
                </td>
                <td class="header-right">
                    <p class="doc-title">BUKTI PEMBAYARAN /<br>STRUK PESANAN</p>
                    <p class="order-number">#{{ $order->id }}</p>
                    <p class="order-date">{{ $transactionTime }}</p>
                </td>
            </tr>
        </table>

        <div class="header-divider"></div>

        <table class="info-card">
            <tr>
                <td class="info-card-cell info-card-cell-left">
                    <table class="info-row-table">
                        <tr>
                            <td>
                                <span class="info-label">Nama Pelanggan</span>
                                <span class="info-value">{{ $customerName }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <span class="info-label">Nomor WhatsApp</span>
                                <span class="info-value">{{ $customerWhatsapp }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <span class="info-label">Metode Pengambilan</span>
                                <span class="info-value" style="margin-bottom: 0;">Ambil di Toko / Self-Pickup</span>
                            </td>
                        </tr>
                    </table>
                </td>
                <td class="info-card-cell">
                    <table class="info-row-table">
                        <tr>
                            <td>
                                <span class="info-label">Metode Pembayaran</span>
                                <span class="info-value">{{ $paymentMethodLabel }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <span class="info-label">Status Pesanan</span>
                                <span class="info-value">{{ $orderStatusLabel }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <span class="info-label">Status Pembayaran</span>
                                <span class="status-badge {{ $paymentBadgeClass }}">{{ $paymentStatusLabel }}</span>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th width="46%">Produk</th>
                    <th width="10%" class="text-center">Qty</th>
                    <th width="22%" class="text-right">Harga Satuan</th>
                    <th width="22%" class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($order->items as $item)
                    @php
                        $productName = filled($item->product_name)
                            ? $item->product_name
                            : ($item->product?->name ?? 'Produk Dihapus');

                        $qty = max(0, (int) ($item->quantity ?? 0));
                        $subtotal = (int) ($item->subtotal ?? 0);
                        $unitPrice = $item->unit_price
                            ?? ($qty > 0 ? (int) round($subtotal / $qty) : 0);
                    @endphp
                    <tr>
                        <td class="product-name">{{ $productName }}</td>
                        <td class="text-center">{{ $qty }}</td>
                        <td class="text-right">Rp {{ number_format((int) $unitPrice, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center" style="color: #57423b;">Tidak ada rincian produk.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="summary-outer-table">
            <tr>
                <td class="summary-spacer"></td>
                <td class="summary-box-cell">
                    <table class="summary-inner-table">
                        <tr>
                            <td>Subtotal ({{ $totalItems }} item)</td>
                            <td class="text-right">Rp {{ number_format($itemsSubtotal, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="summary-total-row">
                            <td>Total Pembayaran</td>
                            <td class="total-value">Rp {{ number_format($grandTotal, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <div class="closing-note-box">
            <p class="closing-note-text">
                <em>Terima kasih telah berbelanja di Toko Dapur Unda. Struk ini merupakan bukti pembayaran dan pengambilan pesanan yang sah.</em>
            </p>
            <p class="printed-at">Dicetak pada: {{ $printedAt }}</p>
        </div>
    </div>
</body>

</html>
