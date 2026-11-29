@props(['testimonials' => collect()])

<section class="my-12 sm:my-16" aria-labelledby="testimonials-title" data-home-reveal>
    <div class="mb-6 flex flex-col gap-2 sm:mb-8">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-orange-800">Cerita pelanggan</p>
        <h2 id="testimonials-title" class="font-serif text-2xl font-semibold tracking-tight text-stone-900 sm:text-3xl">
            Momen nikmat bersama Dapur Unda
        </h2>
        <p class="max-w-2xl text-sm leading-6 text-stone-600 sm:text-base">
            Ulasan dari pelanggan dengan pesanan yang telah selesai.
        </p>
    </div>

    @if (!empty($testimonials) && $testimonials->isNotEmpty())
        <div class="grid gap-4 md:grid-cols-3">
            @foreach ($testimonials as $testimonial)
                @php
                    $customerName = $testimonial->user?->name ?: ($testimonial->order?->customer_name ?: 'Pelanggan Dapur Unda');
                    $productName = $testimonial->order?->items?->first()?->product_name ?? 'produk Dapur Unda';
                    $rating = min(max((int) $testimonial->rating, 1), 5);
                    $initials = str($customerName)->squish()->explode(' ')->filter()->map(fn ($part) => str($part)->substr(0, 1))->take(2)->implode('') ?: 'DU';
                @endphp
                <article class="flex h-full flex-col rounded-2xl border border-orange-100 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-full bg-orange-100 font-bold text-orange-900" aria-hidden="true">
                            {{ $initials }}
                        </span>
                        <div>
                            <h3 class="font-semibold text-stone-900">{{ $customerName }}</h3>
                            <p class="text-sm text-stone-600">Pembeli {{ $productName }}</p>
                        </div>
                    </div>
                    <p class="mt-5 flex-1 text-sm leading-6 text-stone-700">&ldquo;{{ $testimonial->body }}&rdquo;</p>
                    <p class="mt-4 text-amber-600" aria-label="Rating {{ $rating }} dari 5 bintang">
                        <span aria-hidden="true">{{ str_repeat('★', $rating) }}{{ str_repeat('☆', 5 - $rating) }}</span>
                        <span class="sr-only">Rating: {{ $rating }} dari 5 bintang</span>
                    </p>
                </article>
            @endforeach
        </div>
    @else
        <p class="rounded-2xl border border-dashed border-orange-200 bg-white p-5 text-sm leading-6 text-stone-600">
            Belum ada ulasan dari pesanan yang selesai. Cerita pelanggan akan tampil di sini setelah tersedia.
        </p>
    @endif
</section>
