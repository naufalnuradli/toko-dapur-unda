@extends('layouts.customer')

@section('title', $order ? 'Pesanan Berhasil — Dapur Unda' : 'Checkout — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-checkout.css') }}">
@endpush

@section('content')
    @include('components.customer.header')

    <main class="page-main checkout-page-main">
        <div class="main-content">
            @if ($order)
                <nav class="checkout-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="checkout-back-link">
                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        <span>Kembali ke Beranda</span>
                    </a>
                </nav>

                <header class="checkout-heading">
                    <p class="checkout-eyebrow">PESANAN TERSIMPAN</p>
                    <h1>Status Pesanan</h1>
                    <p>Nomor pesanan #{{ $order->id }}. Simpan nomor ini untuk pengambilan di outlet.</p>
                </header>

                <section class="checkout-success-card" data-order-success data-order-id="{{ $order->id }}"
                    aria-labelledby="order-success-title">
                    <div class="checkout-success-heading">
                        <span class="checkout-step-number" aria-hidden="true">✓</span>
                        <div>
                            <h2 id="order-success-title">Ringkasan Pesanan</h2>
                            <p>Status pesanan: <strong>{{ str($order->order_status)->replace('_', ' ')->title() }}</strong></p>
                        </div>
                    </div>

                    <dl class="checkout-order-meta">
                        <div>
                            <dt>Status pembayaran</dt>
                            <dd>{{ str($order->payment_status)->replace('_', ' ')->title() }}</dd>
                        </div>
                        <div>
                            <dt>Metode pembayaran</dt>
                            <dd><x-payment-logo :method="$order->payment_method" size="md" /></dd>
                        </div>
                        <div>
                            <dt>Pengambilan</dt>
                            <dd>{{ $order->pickup_date->format('d M Y') }},
                                {{ substr($order->pickup_opens_at, 0, 5) }}–{{ substr($order->pickup_closes_at, 0, 5) }} WIB
                            </dd>
                        </div>
                        <div>
                            <dt>Total pesanan</dt>
                            <dd class="checkout-order-total">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <ul class="checkout-order-items">
                        @foreach ($order->items as $item)
                            <li>
                                <span>{{ $item->product_name }} <small>× {{ $item->quantity }}</small></span>
                                <strong>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</strong>
                            </li>
                        @endforeach
                    </ul>

                    @if ($order->payment_method === 'cash')
                        <p class="checkout-note">Pembayaran tunai dilakukan di kasir saat mengambil pesanan.</p>
                    @elseif (
                            $order->payment_method === 'qris'
                            && $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PENDING
                            && $order->qris_url !== null
                            && ($order->payment_expires_at === null || $order->payment_expires_at->isFuture())
                        )
                        <div class="checkout-note">
                            <p>Selesaikan pembayaran QRIS sebelum batas waktu berikut.</p>
                            @if ($order->payment_expires_at !== null)
                                <p>Batas pembayaran:
                                    <strong>{{ $order->payment_expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                        WIB</strong>.</p>
                            @endif
                            <a class="button button-primary checkout-submit" href="{{ route('customer.orders.qris', $order) }}">
                                Bayar dengan QRIS
                            </a>
                        </div>
                    @elseif (
                            $order->payment_method === 'bri_va'
                            && $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PENDING
                            && $order->va_number !== null
                            && ($order->payment_expires_at === null || $order->payment_expires_at->isFuture())
                        )
                        <div class="checkout-note">
                            <p>Selesaikan pembayaran BRI Virtual Account sebelum batas waktu berikut.</p>
                            @if ($order->payment_expires_at !== null)
                                <p>Batas pembayaran:
                                    <strong>{{ $order->payment_expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                        WIB</strong>.</p>
                            @endif
                            <a class="button button-primary checkout-submit" href="{{ route('customer.orders.va', $order) }}">
                                Bayar dengan BRI Virtual Account
                            </a>
                        </div>
                    @elseif (
                            $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PENDING
                            && $order->snap_token !== null
                            && $order->payment_expires_at?->isFuture()
                        )
                        <div class="checkout-note" data-snap-payment data-snap-token="{{ $order->snap_token }}">
                            <p>Selesaikan pembayaran dalam 15 menit. Jika pembayaran tidak selesai tepat waktu, pesanan dibatalkan
                                dan stok dilepas.</p>
                            <p>Batas pembayaran:
                                <strong>{{ $order->payment_expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                    WIB</strong>.</p>
                            <button class="button button-primary checkout-submit" type="button" data-snap-pay>
                                Bayar sekarang
                            </button>
                        </div>
                    @else
                        <p class="checkout-note">
                            @if ($order->payment_status === \App\Models\Order::PAYMENT_STATUS_PAID)
                                Pembayaran telah dikonfirmasi.
                            @elseif ($order->payment_status === \App\Models\Order::PAYMENT_STATUS_EXPIRED)
                                Batas pembayaran telah berakhir dan pesanan dibatalkan.
                            @elseif ($order->payment_status === \App\Models\Order::PAYMENT_STATUS_FAILED)
                                Pembayaran gagal dan pesanan dibatalkan. Silakan buat pesanan baru.
                            @else
                                Pesanan ini tidak memiliki sesi pembayaran aktif. Hubungi toko sebelum mencoba membayar kembali.
                            @endif
                        </p>
                    @endif

                    <p class="checkout-feedback" data-checkout-feedback role="status" aria-live="polite" hidden></p>
                    <a class="button button-primary checkout-submit" href="{{ route('home') }}#katalog">Kembali ke Katalog</a>
                </section>
            @else
                <nav class="checkout-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('cart.index') }}" class="checkout-back-link">
                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        <span>Kembali ke Keranjang</span>
                    </a>
                </nav>

                <header class="checkout-heading">
                    <p class="checkout-eyebrow">CHECKOUT &amp; PEMBAYARAN</p>
                    <h1>Selesaikan Pesanan</h1>
                    <p>Pesanan segar untuk diambil langsung di outlet Dapur Unda.</p>
                </header>

                <form class="checkout-grid" method="POST" action="{{ route('checkout.store') }}" data-checkout-form
                    data-has-active-order="{{ ! empty($activeCustomerOrder) ? 'true' : 'false' }}"
                    data-status-url="{{ route('checkout.show') }}" data-orders-url="{{ route('orders.index') }}" novalidate>
                    @csrf
                    <div class="checkout-details">
                        <section class="checkout-card pickup-card" aria-labelledby="pickup-title">
                            <div class="checkout-card-icon" aria-hidden="true">
                                <svg aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path>
                                    <circle cx="12" cy="10" r="2.5"></circle>
                                </svg>
                            </div>
                            <div class="pickup-copy">
                                <div class="checkout-card-kicker-row">
                                    <p class="checkout-card-kicker">LOKASI PENGAMBILAN MANDIRI</p>
                                    <span class="checkout-pill">HANYA DI OUTLET</span>
                                </div>
                                <h2 id="pickup-title">Outlet Dapur Unda</h2>
                                <address>Jl. Raden Benggali no. 1 Perumahan Taman Sindang (eks pabrik es), Kec. Sindang,
                                    Indramayu 45222</address>
                                <p class="pickup-hours"><strong>Jam operasional:</strong> Setiap hari, 07.00–20.00 WIB</p>
                                <p class="pickup-schedule">Waktu pengambilan ditentukan otomatis: pesanan hingga pukul 16.00 WIB
                                    untuk hari yang sama; setelahnya untuk hari berikutnya.</p>
                            </div>
                        </section>

                        <section class="checkout-card" aria-labelledby="customer-info-title">
                            <div class="checkout-section-heading">
                                <span class="checkout-step-number" aria-hidden="true">1</span>
                                <h2 id="customer-info-title">Identitas Pemesan</h2>
                                <span class="checkout-section-caption">DATA PENGAMBIL</span>
                            </div>

                            <div class="checkout-fields">
                                <div class="checkout-field">
                                    <label for="checkout-name">Nama pemesan</label>
                                    <input id="checkout-name" name="name" type="text" value="{{ old('name', $customer->name) }}"
                                        maxlength="255" autocomplete="name" required aria-describedby="checkout-name-error">
                                    <p class="checkout-field-error" id="checkout-name-error" data-field-error="name" hidden></p>
                                </div>
                                <div class="checkout-field">
                                    <label for="checkout-whatsapp">Nomor WhatsApp</label>
                                    <input id="checkout-whatsapp" name="whatsapp" type="tel"
                                        value="{{ old('whatsapp', $customer->whatsapp) }}" maxlength="20" autocomplete="tel"
                                        inputmode="tel" placeholder="08xxxxxxxxxx" required
                                        aria-describedby="checkout-whatsapp-error">
                                    <p class="checkout-field-error" id="checkout-whatsapp-error" data-field-error="whatsapp"
                                        hidden></p>
                                </div>
                            </div>
                        </section>

                        <fieldset class="checkout-card payment-card">
                            <legend class="checkout-section-heading">
                                <span class="checkout-step-number" aria-hidden="true">2</span>
                                <span class="checkout-legend-title">Pilih Cara Pembayaran</span>
                                <span class="checkout-section-caption">KASIR</span>
                            </legend>
                            <div class="payment-options">
                                <label class="payment-option is-selected" data-payment-option>
                                    <input type="radio" name="payment_method" value="qris" checked>
                                    <x-payment-logo method="qris" size="lg" />
                                    <span class="payment-option-copy">
                                        <span class="payment-option-title">QRIS <span
                                                class="checkout-pill checkout-pill-accent">ONLINE</span></span>
                                        <span>Bayar menggunakan aplikasi mobile banking atau dompet digital.</span>
                                    </span>
                                </label>
                                <label class="payment-option" data-payment-option>
                                    <input type="radio" name="payment_method" value="bri_va">
                                    <x-payment-logo method="bri_va" size="lg" />
                                    <span class="payment-option-copy">
                                        <span class="payment-option-title">BRI Virtual Account <span
                                                class="checkout-pill checkout-pill-accent">ONLINE</span></span>
                                        <span>Pembayaran transfer virtual account melalui Midtrans.</span>
                                    </span>
                                </label>
                                <label class="payment-option" data-payment-option>
                                    <input type="radio" name="payment_method" value="cash">
                                    <x-payment-logo method="cash" size="lg" />
                                    <span class="payment-option-copy">
                                        <span class="payment-option-title">Tunai <span
                                                class="checkout-pill checkout-pill-accent">OFFLINE</span></span>
                                        <span>Bayar saat mengambil pesanan di outlet Dapur Unda.</span>
                                    </span>
                                </label>
                            </div>
                            <p class="checkout-field-error" data-field-error="payment_method" hidden></p>
                        </fieldset>
                    </div>

                    <aside class="checkout-summary checkout-card" aria-labelledby="checkout-summary-title">
                        <div class="checkout-summary-heading">
                            <h2 id="checkout-summary-title">Ringkasan Pesanan</h2>
                            <span class="checkout-pill" data-checkout-item-count>0 item</span>
                        </div>
                        <p class="checkout-summary-empty" data-checkout-empty hidden>Keranjang kosong. Kembali ke katalog untuk
                            memilih produk.</p>
                        <ul class="checkout-summary-items" data-checkout-items></ul>

                        <div class="checkout-summary-breakdown" data-checkout-breakdown>
                            <div class="checkout-summary-row">
                                <span>Subtotal produk</span>
                                <span data-checkout-subtotal>Rp 0</span>
                            </div>
                            <div class="checkout-summary-row">
                                <span>Metode pembayaran</span>
                                <span data-checkout-selected-method>QRIS (Online)</span>
                            </div>
                            <div class="checkout-summary-row">
                                <span>Biaya penanganan</span>
                                <span>Gratis (Rp 0)</span>
                            </div>
                        </div>

                        <div class="checkout-summary-total">
                            <span>Total akhir pembayaran</span>
                            <strong data-checkout-total>Rp 0</strong>
                        </div>
                        <p class="checkout-summary-note">Harga dan ketersediaan stok akan diverifikasi ulang oleh server. Tidak
                            ada ongkos kirim atau PPN.</p>
                        <p class="checkout-feedback" data-checkout-feedback role="status" aria-live="polite" hidden></p>
                        <button class="button button-primary checkout-submit" type="submit" data-checkout-submit>
                            Buat Pesanan
                        </button>
                        <p class="checkout-submit-note">Pesanan online berstatus menunggu pembayaran. Pembayaran tunai dilakukan
                            saat pengambilan.</p>
                    </aside>
                </form>
            @endif
        </div>
    </main>

    @include('components.customer.footer')
@endsection

@push('scripts')
    @if (
            $order
            && $order->payment_method !== 'cash'
            && $order->payment_status === \App\Models\Order::PAYMENT_STATUS_PENDING
            && $order->snap_token !== null
            && $order->payment_expires_at?->isFuture()
        )
        <script
            src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('services.midtrans.client_key') }}" defer></script>
    @endif
    <script src="{{ asset('js/customer-checkout.js') }}" defer></script>
@endpush