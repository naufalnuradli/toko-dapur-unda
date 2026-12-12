<section id="faq" data-scroll-section="faq" class="landing-section my-12 sm:my-16" aria-labelledby="faq-title">
    <div class="du-reveal mb-6 flex flex-col gap-2 sm:mb-8">
        <p class="du-section-eyebrow">Bantuan belanja</p>
        <h2 id="faq-title" class="du-section-title font-serif text-2xl font-semibold tracking-tight sm:text-3xl">
            Pertanyaan yang sering diajukan
        </h2>
        <p class="du-section-subtitle max-w-2xl text-sm leading-6 sm:text-base">
            Informasi seputar pemesanan, pengambilan di outlet, metode pembayaran, dan kesegaran produk Toko Dapur Unda.
        </p>
    </div>

    <div class="grid gap-3" data-faq-list>
        @foreach ([
                ['Apakah pesanan bisa dikirim?', 'Saat ini pesanan hanya bisa diambil langsung di outlet Dapur Unda, Jl. Raden Benggali no. 1, Sindang, Indramayu, belum mendukung proses pengantaran. Outlet buka setiap hari pukul 07.00–20.00 WIB.'],
                ['Metode pembayaran apa saja yang tersedia?', 'Pembayaran online tersedia melalui QRIS dan BRI Virtual Account. Anda juga dapat memilih pembayaran tunai dan membayar saat mengambil pesanan di kasir.'],
                ['Bagaimana cara memesan?', 'Pilih produk dari katalog, masukkan ke keranjang, lalu lanjutkan checkout. Anda perlu masuk ke akun untuk membuat pesanan dan memilih metode pembayaran.'],
                ['Berapa lama waktu untuk menyelesaikan pembayaran online?', 'Proses pembayaran berlaku selama 15 menit. Jika pesanan masih menunggu pembayaran, Anda dapat melanjutkan melalui bagian Pesanan Aktif di halaman beranda sebelum batas waktunya berakhir.'],
            ] as [$question, $answer])
            <div class="du-faq-item" data-faq-item data-reveal data-reveal-delay="{{ $loop->index * 55 }}">
                <button
                    type="button"
                    class="du-faq-question flex w-full cursor-pointer items-center justify-between gap-4 border-0 bg-transparent p-4 text-left font-semibold text-[#271811] focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#7f2500] sm:p-5"
                    aria-expanded="false"
                    aria-controls="du-faq-answer-{{ $loop->index }}"
                >
                    <span>{{ $question }}</span>
                    <span class="du-faq-icon" aria-hidden="true">+</span>
                </button>
                <div id="du-faq-answer-{{ $loop->index }}" class="du-faq-answer">
                    <div class="du-faq-answer-inner">
                        <div class="px-4 pb-4 sm:px-5 sm:pb-5">
                            <p class="max-w-3xl text-sm leading-6 text-stone-600">{{ $answer }}</p>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>