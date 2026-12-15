@props(['categories'])

<section id="kategori" data-scroll-section="kategori" class="landing-section my-12 sm:my-16" aria-labelledby="featured-categories-title">
    <div class="du-reveal mb-6 flex flex-col gap-2 sm:mb-8">
        <p class="du-section-eyebrow">Jelajahi pilihan</p>
        <h2 id="featured-categories-title"
            class="du-section-title font-serif text-2xl font-semibold tracking-tight sm:text-3xl">
            Kategori unggulan
        </h2>
        <p class="du-section-subtitle max-w-2xl text-sm leading-6 sm:text-base">
            Ketuk kategori untuk langsung menyaring katalog.
        </p>
    </div>

    @if ($categories->isNotEmpty())
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-featured-categories>
            @foreach ($categories as $category)
                <button
                    class="landing-card du-category-card group overflow-hidden text-left cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7f2500]"
                    type="button" data-category="{{ $category['slug'] }}" data-featured-category data-reveal data-reveal-delay="{{ ($loop->index % 4) * 60 }}" aria-pressed="false">
                    <img class="h-36 w-full object-cover transition duration-300 group-hover:scale-[1.02] sm:h-40"
                        src="{{ $category['image_url'] }}" alt="" width="320" height="160" loading="lazy" decoding="async">
                    <span class="flex items-center justify-between gap-3 p-4">
                        <span>
                            <span class="block font-semibold text-stone-900">{{ $category['name'] }}</span>
                            <span class="mt-1 block text-sm text-stone-600">{{ $category['product_count'] }} pilihan</span>
                        </span>
                        <svg aria-hidden="true" viewBox="0 0 24 24"
                            class="size-5 shrink-0 fill-none stroke-current text-[#7f2500]" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14m-6-6 6 6-6 6"></path>
                        </svg>
                    </span>
                </button>
            @endforeach
        </div>
    @else
        <p class="rounded-2xl border border-orange-100 bg-white p-5 text-sm text-stone-600">
            Kategori produk akan tampil di sini setelah katalog tersedia.
        </p>
    @endif
</section>