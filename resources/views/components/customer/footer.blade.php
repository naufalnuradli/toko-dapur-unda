<footer id="kontak" class="site-footer">
    <div class="footer-content">
        <div class="footer-columns">
            <section class="footer-about" data-reveal data-reveal-delay="0">
                <a class="footer-brand-header" href="{{ route('home') }}">
                    <img
                        src="{{ asset('images/dapurunda.webp') }}"
                        alt="Dapur Unda Artisanal Bakery"
                        class="footer-brand-logo"
                    >
                    <span class="footer-brand-text">
                        <span class="footer-brand">Dapur Unda</span>
                        <span class="brand-tagline">Artisanal Bakery</span>
                    </span>
                </a>
                <p class="footer-description">Kudapan dan roti harian dengan adonan fermentasi alami, bahan pilihan
                    tanpa pengawet. Tersedia hangat setiap hari untuk dinikmati bersama keluarga.</p>
            </section>

            <section class="footer-contact" data-reveal data-reveal-delay="60">
                <h2>Outlet &amp; Jam Operasional</h2>
                <a class="contact-address contact-address-link" href="https://maps.app.goo.gl/eCU2kH9WJyWdA98G6"
                    target="_blank" rel="noopener noreferrer"
                    aria-label="Buka lokasi outlet Toko Dapur Unda di Google Maps">
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path>
                        <circle cx="12" cy="10" r="2.5"></circle>
                    </svg>
                    <div>
                        <p>Jl. Raden Benggali no. 1 Perumahan Taman Sindang (eks pabrik es) kec. Sindang, Indramayu
                            45222</p>
                        <strong>Titik Pengambilan Pesanan</strong>
                    </div>
                </a>
                <p class="contact-line">
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 7v5l3 2"></path>
                    </svg>
                    Buka Setiap Hari: 07:00 – 20:00 WIB
                </p>
                <a class="contact-line contact-link" href="https://wa.me/6281234567890" target="_blank"
                    rel="noopener noreferrer" aria-label="Chat WhatsApp Toko Dapur Unda di +62 812-3456-7890">
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M21 15a4 4 0 0 1-4 4H8l-5 2V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"></path>
                    </svg>
                    <span>WhatsApp: +62 812-3456-7890</span>
                </a>
            </section>

            <section class="footer-payments" data-reveal data-reveal-delay="120">
                <h2>Metode Pembayaran</h2>
                <p>Didukung integrasi aman kasir dan gerbang transaksi otomatis:</p>
                <div class="payment-list">
                    <x-payment-logo method="qris" size="sm" class="footer-payment-badge" />
                    <x-payment-logo method="bri_va" size="sm" class="footer-payment-badge" />
                    <x-payment-logo method="tunai" size="sm" class="footer-payment-badge" />
                </div>
            </section>
        </div>

        <div class="footer-bottom">
            <p>© 2026 Toko Dapur Unda. Seluruh hak cipta dilindungi.</p>
            <strong>Bakery Ordering System <span aria-hidden="true">•</span> Pickup Point</strong>
        </div>
    </div>
</footer>