@props(['categories'])

<section class="my-12 sm:my-16" aria-labelledby="featured-categories-title" data-home-reveal>
    <div class="mb-6 flex flex-col gap-2 sm:mb-8">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-orange-800">Jelajahi pilihan</p>
        <h2 id="featured-categories-title" class="font-serif text-2xl font-semibold tracking-tight text-stone-900 sm:text-3xl">
            Kategori unggulan
        </h2>
        <p class="max-w-2xl text-sm leading-6 text-stone-600 sm:text-base">
            Ketuk kategori untuk langsung menyaring katalog.
        </p>
    </div>

    @if ($categories->isNotEmpty())
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-featured-categories>
            @foreach ($categories as $category)
                <button
                    class="group overflow-hidden rounded-2xl border border-orange-100 bg-white text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-800 aria-pressed:ring-2 aria-pressed:ring-orange-700"
                    type="button"
                    data-category="{{ $category['slug'] }}"
                    data-featured-category
                    aria-pressed="false"
                >
                    <img
                        class="h-36 w-full object-cover transition duration-300 group-hover:scale-[1.02] sm:h-40"
                        src="{{ $category['image_url'] }}"
                        alt=""
                        loading="lazy"
                    >
                    <span class="flex items-center justify-between gap-3 p-4">
                        <span>
                            <span class="block font-semibold text-stone-900">{{ $category['name'] }}</span>
                            <span class="mt-1 block text-sm text-stone-600">{{ $category['product_count'] }} pilihan</span>
                        </span>
                        <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5 shrink-0 fill-none stroke-current text-orange-800" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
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
