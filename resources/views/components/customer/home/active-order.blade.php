@props(['order'])

<section id="pesanan" class="my-12 scroll-mt-24 sm:my-16" aria-labelledby="active-order-title" data-home-reveal>
    <div class="rounded-3xl border border-orange-200 bg-orange-50 p-5 sm:p-8">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-orange-800">Pembayaran belum selesai</p>
                <h2 id="active-order-title" class="mt-2 font-serif text-2xl font-semibold tracking-tight text-stone-900 sm:text-3xl">
                    Pesanan aktif Anda
                </h2>
                <p class="mt-2 max-w-xl text-sm leading-6 text-stone-600">
                    Lanjutkan pembayaran pesanan ini melalui halaman aman Xendit.
                </p>
            </div>

            <a
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-orange-800 px-5 py-3 text-sm font-bold text-white transition hover:bg-orange-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-900"
                href="{{ $order->xendit_invoice_url }}"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Lanjutkan pembayaran pesanan nomor {{ $order->id }} di Xendit"
            >
                Lanjutkan pembayaran
                <svg aria-hidden="true" viewBox="0 0 24 24" class="size-4 fill-none stroke-current" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 4h6v6m-10 4L20 4"></path>
                    <path d="M18 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6"></path>
                </svg>
            </a>
        </div>

        <dl class="mt-6 grid gap-3 border-t border-orange-200 pt-5 text-sm sm:grid-cols-3">
            <div>
                <dt class="text-stone-600">Order ID</dt>
                <dd class="mt-1 font-semibold text-stone-900">#{{ $order->id }}</dd>
            </div>
            <div>
                <dt class="text-stone-600">Total pesanan</dt>
                <dd class="mt-1 font-semibold text-stone-900">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-stone-600">Batas pembayaran</dt>
                <dd class="mt-1 font-semibold text-stone-900">
                    {{ $order->payment_expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                </dd>
            </div>
        </dl>
    </div>
</section>
