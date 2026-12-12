<section class="admin-report-metrics" aria-label="Ringkasan metrik laporan penjualan">
    <article class="admin-report-metric">
        <div class="admin-report-metric-copy">
            <span class="admin-report-eyebrow">Total Pendapatan</span>
            <strong class="admin-report-value is-primary">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</strong>
            <span class="admin-report-metric-note">
                Rata-rata Rp {{ number_format($averageOrderValue, 0, ',', '.') }}/transaksi
            </span>
        </div>
        <span class="admin-report-metric-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"></polyline>
                <polyline points="16 7 22 7 22 13"></polyline>
            </svg>
        </span>
    </article>

    <article class="admin-report-metric">
        <div class="admin-report-metric-copy">
            <span class="admin-report-eyebrow">Jumlah Transaksi</span>
            <strong class="admin-report-value">{{ number_format($transactionCount) }} <small>Transaksi</small></strong>
            <span class="admin-report-metric-note">Pesanan terbayar / selesai</span>
        </div>
        <span class="admin-report-metric-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                <path d="M3 6h18"></path>
                <path d="M16 10a4 4 0 0 1-8 0"></path>
            </svg>
        </span>
    </article>

    <article class="admin-report-metric">
        <div class="admin-report-metric-copy">
            <span class="admin-report-eyebrow">Pembayaran Online</span>
            <strong class="admin-report-value">Rp {{ number_format($onlineRevenue, 0, ',', '.') }}</strong>
            <span class="admin-report-metric-note">
                {{ number_format($onlineCount) }} transaksi (QRIS &amp; BRI VA)
            </span>
        </div>
        <span class="admin-report-metric-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                <line x1="2" y1="10" x2="22" y2="10"></line>
            </svg>
        </span>
    </article>

    <article class="admin-report-metric">
        <div class="admin-report-metric-copy">
            <span class="admin-report-eyebrow">Pembayaran Tunai</span>
            <strong class="admin-report-value">Rp {{ number_format($cashRevenue, 0, ',', '.') }}</strong>
            <span class="admin-report-metric-note">
                {{ number_format($cashCount) }} transaksi tunai di toko
            </span>
        </div>
        <span class="admin-report-metric-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                <circle cx="12" cy="12" r="2"></circle>
                <path d="M6 12h.01M18 12h.01"></path>
            </svg>
        </span>
    </article>
</section>
