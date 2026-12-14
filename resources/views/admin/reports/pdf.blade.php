<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan - Toko Dapur Unda</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 14mm;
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

        .top-accent-bar {
            height: 5px;
            background-color: #7f2500;
            margin-bottom: 14px;
        }

        .letterhead {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            border-bottom: 1.5px solid #edd2c7;
            padding-bottom: 10px;
        }

        .letterhead td {
            vertical-align: top;
            padding-bottom: 10px;
        }

        .brand-lockup {
            width: 100%;
            border-collapse: collapse;
        }

        .brand-lockup td {
            vertical-align: top;
            padding-bottom: 0;
        }

        .brand-logo-cell {
            width: 52px;
            padding-right: 10px;
        }

        .brand-logo-img {
            display: block;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background-color: #ffffff;
            border: 1px solid #edd2c7;
        }

        .store-name {
            margin: 0 0 2px;
            font-size: 15px;
            font-weight: 700;
            color: #7f2500;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .store-tagline {
            margin: 0 0 4px;
            font-size: 8.5px;
            color: #9f3c16;
            font-style: italic;
        }

        .store-meta {
            margin: 0;
            font-size: 8px;
            color: #57423b;
        }

        .doc-heading {
            text-align: right;
        }

        .doc-title {
            margin: 0 0 4px;
            font-size: 13px;
            font-weight: 700;
            color: #271811;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .doc-meta {
            margin: 0;
            font-size: 8.5px;
            color: #57423b;
        }

        .doc-meta strong {
            color: #271811;
        }

        .summary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 14px;
        }

        .summary-card {
            width: 25%;
            padding: 9px 10px;
            border: 1px solid #edd2c7;
            border-top: 3px solid #7f2500;
            background-color: #fff8f6;
            vertical-align: top;
        }

        .summary-label {
            margin: 0 0 4px;
            font-size: 7.5px;
            font-weight: 700;
            color: #57423b;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .summary-value {
            margin: 0 0 2px;
            font-size: 11.5px;
            font-weight: 700;
            color: #7f2500;
        }

        .summary-sub {
            margin: 0;
            font-size: 7.5px;
            color: #57423b;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        .data-table thead th {
            padding: 7px 6px;
            background-color: #7f2500;
            color: #ffffff;
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border: 1px solid #7f2500;
        }

        .data-table tbody td {
            padding: 6px;
            border: 1px solid #edd2c7;
            font-size: 8.5px;
            vertical-align: top;
        }

        .data-table tbody tr:nth-child(even) td {
            background-color: #fff8f6;
        }

        .data-table tfoot td {
            padding: 8px 6px;
            border: 1px solid #7f2500;
            background-color: #f7e4dc;
            color: #7f2500;
            font-size: 9.5px;
            font-weight: 700;
        }

        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }

        .muted {
            display: block;
            font-size: 7.5px;
            color: #57423b;
        }

        .empty-box {
            padding: 20px;
            border: 1px solid #edd2c7;
            background-color: #fff8f6;
            text-align: center;
            color: #57423b;
        }

        .footer-note {
            margin-top: 14px;
            font-size: 7.5px;
            color: #57423b;
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('images/dapurunda.webp');
        $logoSrc = is_file($logoPath) ? $logoPath : null;
    @endphp
    <div class="top-accent-bar"></div>

    <table class="letterhead">
        <tr>
            <td style="width: 55%;">
                <table class="brand-lockup">
                    <tr>
                        @if ($logoSrc)
                            <td class="brand-logo-cell">
                                <img src="{{ $logoSrc }}" alt="Dapur Unda Artisanal Bakery" class="brand-logo-img">
                            </td>
                        @endif
                        <td>
                            <p class="store-name">TOKO DAPUR UNDA</p>
                            <p class="store-tagline">Roti Hangat &amp; Sajian Rumahan Terpercaya</p>
                            <p class="store-meta">Dokumen Resmi Administrasi Penjualan Outlet</p>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="doc-heading" style="width: 45%;">
                <p class="doc-title">LAPORAN PENJUALAN</p>
                <p class="doc-meta"><strong>Periode:</strong> {{ $periodLabel }}</p>
                <p class="doc-meta"><strong>Metode Pembayaran:</strong> {{ $paymentMethodFilterLabel }}</p>
                <p class="doc-meta"><strong>Dicetak:</strong> {{ $printedAt }}</p>
            </td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            <td class="summary-card">
                <p class="summary-label">Total Pendapatan</p>
                <p class="summary-value">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
                <p class="summary-sub">Rata-rata Rp {{ number_format($averageOrderValue, 0, ',', '.') }}/nota</p>
            </td>
            <td class="summary-card">
                <p class="summary-label">Jumlah Transaksi</p>
                <p class="summary-value">{{ number_format($transactionCount) }} Transaksi</p>
                <p class="summary-sub">Pesanan terbayar / selesai</p>
            </td>
            <td class="summary-card">
                <p class="summary-label">Pembayaran Online</p>
                <p class="summary-value">Rp {{ number_format($onlineRevenue, 0, ',', '.') }}</p>
                <p class="summary-sub">{{ number_format($onlineCount) }} transaksi (QRIS &amp; BRI VA)</p>
            </td>
            <td class="summary-card">
                <p class="summary-label">Pembayaran Tunai</p>
                <p class="summary-value">Rp {{ number_format($cashRevenue, 0, ',', '.') }}</p>
                <p class="summary-sub">{{ number_format($cashCount) }} transaksi tunai</p>
            </td>
        </tr>
    </table>

    @if ($orders->isEmpty())
        <div class="empty-box">
            Tidak ada transaksi penjualan valid pada periode dan filter yang dipilih.
        </div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">No</th>
                    <th class="text-left" style="width: 17%;">No. Pesanan</th>
                    <th class="text-center" style="width: 14%;">Tanggal &amp; Waktu</th>
                    <th class="text-left" style="width: 18%;">Customer</th>
                    <th class="text-left" style="width: 24%;">Item Terjual</th>
                    <th class="text-center" style="width: 10%;">Metode</th>
                    <th class="text-right" style="width: 12%;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $index => $order)
                    @php
                        $createdAtWib = $order->created_at->timezone('Asia/Jakarta');
                        $orderCode = '#ORD-'.$createdAtWib->format('Ym').'-'.str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
                        $itemsSummary = $order->items
                            ->map(fn ($item) => $item->quantity.'x '.(filled($item->product_name) ? $item->product_name : ($item->product?->name ?? 'Produk Dihapus')))
                            ->implode(', ');
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="text-left"><strong>{{ $orderCode }}</strong></td>
                        <td class="text-center">
                            {{ $createdAtWib->format('d/m/Y') }}
                            <span class="muted">{{ $createdAtWib->format('H:i') }} WIB</span>
                        </td>
                        <td class="text-left">
                            {{ $order->customer_name }}
                            <span class="muted">{{ $order->customer_whatsapp }}</span>
                        </td>
                        <td class="text-left">{{ $itemsSummary }}</td>
                        <td class="text-center">{{ $paymentMethodLabels[$order->payment_method] ?? $order->payment_method }}</td>
                        <td class="text-right">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" class="text-right">GRAND TOTAL ({{ number_format($transactionCount) }} TRANSAKSI)</td>
                    <td class="text-right">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    <p class="footer-note">Dicetak otomatis melalui Panel Admin Toko Dapur Unda.</p>
</body>
</html>
