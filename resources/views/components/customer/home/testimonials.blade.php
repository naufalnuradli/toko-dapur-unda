@props(['testimonials' => collect()])

<section id="testimoni" data-scroll-section="testimoni" class="landing-section my-12 sm:my-16" aria-labelledby="testimonials-title">
    <div class="du-reveal mb-6 flex flex-col gap-2 sm:mb-8">
        <p class="du-section-eyebrow">Cerita pelanggan</p>
        <h2 id="testimonials-title" class="du-section-title font-serif text-2xl font-semibold tracking-tight sm:text-3xl">
            Momen nikmat bersama Dapur Unda
        </h2>
        <p class="du-section-subtitle max-w-2xl text-sm leading-6 sm:text-base">
            Ulasan dari pelanggan dengan pesanan yang telah selesai.
        </p>
    </div>

    @if (session('success'))
        <div class="testimonial-flash-success" role="status" aria-live="polite">
            <svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 6 9 17l-5-5"></path>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (!empty($testimonials) && $testimonials->isNotEmpty())
        <div class="du-reviews-marquee" data-reveal data-reveal-delay="70">
            <div class="du-reviews-track">
                @for ($copy = 0; $copy < 3; $copy++)
                    <div class="du-reviews-set"@if ($copy > 0) aria-hidden="true"@endif>
                        @foreach ($testimonials as $testimonial)
                            @php
                                $customerName = $testimonial->user?->name ?: ($testimonial->order?->customer_name ?: 'Pelanggan Dapur Unda');
                                $productName = $testimonial->order?->items?->first()?->product_name ?? 'produk Dapur Unda';
                                $rating = min(max((int) $testimonial->rating, 1), 5);
                                $initials = str($customerName)->squish()->explode(' ')->filter()->map(fn ($part) => str($part)->substr(0, 1))->take(2)->implode('') ?: 'DU';
                            @endphp
                            <article class="landing-card du-testimonial-card flex flex-col p-5 sm:p-6">
                                <div class="flex items-center gap-3">
                                    @if ($testimonial->user && $testimonial->user->avatar_url)
                                        <span class="du-review-avatar">
                                            <img
                                                src="{{ $testimonial->user->avatar_url }}"
                                                alt="{{ $customerName }}"
                                                class="du-review-avatar-img"
                                                width="44"
                                                height="44"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                        </span>
                                    @else
                                        <span class="du-review-avatar" aria-hidden="true">
                                            {{ $initials }}
                                        </span>
                                    @endif
                                    <div>
                                        <h3 class="font-semibold text-stone-900">{{ $customerName }}</h3>
                                        <p class="text-sm text-stone-600">Pembeli {{ $productName }}</p>
                                    </div>
                                </div>
                                <p class="mt-5 flex-1 text-sm leading-6 text-stone-700">&ldquo;{{ $testimonial->body }}&rdquo;</p>
                                <p class="du-review-stars mt-4" aria-label="Rating {{ $rating }} dari 5 bintang">
                                    <span aria-hidden="true">{{ str_repeat('★', $rating) }}{{ str_repeat('☆', 5 - $rating) }}</span>
                                    <span class="sr-only">Rating: {{ $rating }} dari 5 bintang</span>
                                </p>
                            </article>
                        @endforeach
                    </div>
                @endfor
            </div>
        </div>
    @else
        <p class="rounded-2xl border border-dashed border-orange-200 bg-white p-5 text-sm leading-6 text-stone-600">
            Belum ada ulasan dari pesanan yang selesai. Cerita pelanggan akan tampil di sini setelah tersedia.
        </p>
    @endif
</section>
