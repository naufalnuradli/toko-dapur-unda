<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Struk Pesanan #{{ $order->id }} - Toko Dapur Unda</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #1f2937;
            margin: 0;
            padding: 28px;
        }

        .receipt-wrapper {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 24px;
        }

        .header {
            border-bottom: 2px solid #7c2d12;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .store-name {
            font-size: 20px;
            font-weight: 700;
            color: #7c2d12;
            margin: 0 0 4px 0;
        }

        .store-address {
            font-size: 10.5px;
            color: #4b5563;
            margin: 0;
            max-width: 340px;
        }

        .doc-title {
            text-align: right;
            vertical-align: top;
        }

        .doc-title h2 {
            font-size: 15px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 4px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .doc-title p {
            font-size: 11px;
            color: #6b7280;
            margin: 0;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
        }

        .meta-table td {
            padding: 8px 12px;
            vertical-align: top;
            font-size: 11.5px;
        }

        .meta-label {
            color: #6b7280;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            display: block;
            margin-bottom: 2px;
        }

        .meta-value {
            font-weight: 700;
            color: #111827;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .items-table th {
            background-color: #7c2d12;
            color: #ffffff;
            text-align: left;
            padding: 9px 10px;
            font-size: 11px;
            font-weight: 700;
        }

        .items-table th.text-right,
        .items-table td.text-right {
            text-align: right;
        }

        .items-table th.text-center,
        .items-table td.text-center {
            text-align: center;
        }

        .items-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 11.5px;
        }

        .items-table tr:last-child td {
            border-bottom: 2px solid #d1d5db;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .summary-table td {
            padding: 6px 0;
            vertical-align: top;
        }

        .payment-box {
            background-color: #fef3c7;
            border: 1px solid #fcd34d;
            border-radius: 6px;
            padding: 12px 14px;
            width: 55%;
        }

        .payment-box.is-paid {
            background-color: #ecfdf5;
            border-color: #6ee7b7;
        }

        .payment-status-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 4px;
            margin-top: 4px;
            background-color: #d97706;
            color: #ffffff;
        }

        .payment-box.is-paid .payment-status-badge {
            background-color: #059669;
        }

        .total-box {
            text-align: right;
            width: 45%;
            padding-left: 16px;
        }

        .total-label {
            font-size: 11px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .total-amount {
            font-size: 20px;
            font-weight: 700;
            color: #7c2d12;
            margin: 0;
        }

        .footer {
            border-top: 1px dashed #d1d5db;
            padding-top: 14px;
            font-size: 10.5px;
            color: #6b7280;
            text-align: center;
        }

        .footer strong {
            color: #374151;
        }
    </style>
</head>

<body>
    @php
        $paymentMethodRaw = strtolower((string) $order->payment_method);
        $isCashMethod = in_array($paymentMethodRaw, ['cash', 'tunai', 'cod', 'tunai_di_toko'], true);
        $paymentMethodLabel = match (true) {
            $isCashMethod => 'Tunai di Toko',
            $paymentMethodRaw === 'xendit' => 'Xendit (Pembayaran Digital)',
            filled($order->payment_method) => ucfirst((string) $order->payment_method),
            default => '-',
        };

        $isPaid = $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PAID;
        $paymentStatusLabel = match (true) {
            $isPaid => 'LUNAS',
            $isCashMethod => 'BELUM LUNAS - TUNAI DI TOKO',
            $order->payment_status === \App\Models\Order::PAYMENT_STATUS_EXPIRED => 'KADALUARSA',
            $order->payment_status === \App\Models\Order::PAYMENT_STATUS_FAILED => 'GAGAL',
            $order->payment_status === \App\Models\Order::PAYMENT_STATUS_REFUNDED => 'DIKEMBALIKAN',
            default => 'BELUM LUNAS',
        };

        $verificationCode = substr(str_pad((string) $order->id, 4, '0', STR_PAD_LEFT), -4);
        $customerName = $order->customer_name ?: ($order->user?->name ?? '-');
    @endphp

    <div class="receipt-wrapper">
        <div class="header">
            <table class="header-table">
                <tr>
                    <td>
                        <h1 class="store-name">Toko Dapur Unda</h1>
                        <p class="store-address">
                            Jl. Raden Benggali no. 1 Perumahan Taman Sindang (eks pabrik es) kec. Sindang, Indramayu
                            45222
                        </p>
                    </td>
                    <td class="doc-title">
                        <h2>Struk Pemesanan</h2>
                        <p>Bukti Pengambilan Self-Pickup</p>
                    </td>
                </tr>
            </table>
        </div>

        <table class="meta-table">
            <tr>
                <td width="25%">
                    <span class="meta-label">Nomor Order</span>
                    <span class="meta-value">#{{ $order->id }}</span>
                </td>
                <td width="25%">
                    <span class="meta-label">Kode Verifikasi</span>
                    <span class="meta-value">{{ $verificationCode }}</span>
                </td>
                <td width="25%">
                    <span class="meta-label">Tanggal Transaksi</span>
                    <span
                        class="meta-value">{{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }}
                        WIB</span>
                </td>
                <td width="25%">
                    <span class="meta-label">Nama Customer</span>
                    <span class="meta-value">{{ $customerName }}</span>
                </td>
            </tr>
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th width="8%" class="text-center">No</th>
                    <th width="42%">Nama Produk</th>
                    <th width="12%" class="text-center">Qty</th>
                    <th width="19%" class="text-right">Harga Satuan</th>
                    <th width="19%" class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $index => $item)
                    @php
                        $unitPrice = $item->unit_price
                            ?? $item->price
                            ?? ($item->quantity > 0 ? (int) round($item->subtotal / $item->quantity) : 0);
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $item->product_name }}</td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-right">Rp {{ number_format($unitPrice, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="summary-table">
            <tr>
                <td class="payment-box {{ $isPaid ? 'is-paid' : '' }}">
                    <div><strong>Metode Pembayaran:</strong> {{ $paymentMethodLabel }}</div>
                    <div>
                        <strong>Status Pembayaran:</strong><br>
                        <span class="payment-status-badge">{{ $paymentStatusLabel }}</span>
                    </div>
                </td>
                <td class="total-box">
                    <div class="total-label">Total Bayar</div>
                    <p class="total-amount">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</p>
                </td>
            </tr>
        </table>

        <div class="footer">
            <p>
                Tunjukkan struk ini atau kode verifikasi <strong>{{ $verificationCode }}</strong> kepada kasir saat
                mengambil pesanan di
                <strong>Toko Dapur Unda Pusat</strong> (Jam Pickup: 07.00 - 20.00 WIB).
            </p>
            <p>Terima kasih telah berbelanja di Toko Dapur Unda.</p>
        </div>
    </div>
</body>

</html>