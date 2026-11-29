<section class="my-12 sm:my-16" aria-labelledby="faq-title" data-home-reveal>
    <div class="mb-6 flex flex-col gap-2 sm:mb-8">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-orange-800">Bantuan belanja</p>
        <h2 id="faq-title" class="font-serif text-2xl font-semibold tracking-tight text-stone-900 sm:text-3xl">
            Pertanyaan yang sering diajukan
        </h2>
    </div>

    <div class="grid gap-3" data-faq-list>
        @foreach ([
                ['Apakah pesanan bisa dikirim?', 'Saat ini pesanan hanya bisa diambil langsung di outlet Dapur Unda, Jl. Raden Benggali no. 1, Sindang, Indramayu, belum mendukung proses pengantaran. Outlet buka setiap hari pukul 07.00–20.00 WIB.'],
                ['Metode pembayaran apa saja yang tersedia?', 'Pembayaran online tersedia melalui QRIS dan BRI Virtual Account. Anda juga dapat memilih pembayaran tunai dan membayar saat mengambil pesanan di kasir.'],
                ['Bagaimana cara memesan?', 'Pilih produk dari katalog, masukkan ke keranjang, lalu lanjutkan checkout. Anda perlu masuk ke akun untuk membuat pesanan dan memilih metode pembayaran.'],
                ['Berapa lama waktu untuk menyelesaikan pembayaran online?', 'Proses pembayaran berlaku selama 15 menit. Jika pesanan masih menunggu pembayaran, Anda dapat melanjutkan melalui bagian Pesanan Aktif di halaman beranda sebelum batas waktunya berakhir.'],
            ] as [$question, $answer])
            <details class="faq-item rounded-2xl border border-orange-100 bg-white shadow-sm" data-faq-item>
                <summary
                    class="faq-question flex cursor-pointer list-none items-center justify-between gap-4 p-4 font-semibold text-stone-900 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-orange-800 sm:p-5"
                    aria-expanded="false">
                    {{ $question }}
                    <span class="faq-icon text-xl text-orange-800" aria-hidden="true">+</span>
                </summary>
                <div class="faq-answer">
                    <div class="faq-answer-inner px-4 pb-4 sm:px-5 sm:pb-5">
                        <p class="max-w-3xl text-sm leading-6 text-stone-600">{{ $answer }}</p>
                    </div>
                </div>
            </details>
        @endforeach
    </div>
</section>