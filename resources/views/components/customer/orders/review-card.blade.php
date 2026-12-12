@props([
    'order',
    'resolveProductThumb',
    'variant' => 'inline',
])

@php
    $firstItem = $order->items->first();
    $primaryProductName = filled($firstItem?->product_name)
        ? $firstItem->product_name
        : ($firstItem?->product?->name ?? 'Menu Toko Dapur Unda');
    $extraItemsCount = max(0, $order->items->count() - 1);
    $primaryThumbUrl = $firstItem ? $resolveProductThumb($firstItem) : null;

    $ratingLabels = [
        1 => 'Kurang Memuaskan',
        2 => 'Perlu Perbaikan',
        3 => 'Cukup Enak',
        4 => 'Enak & Memuaskan',
        5 => 'Sangat Enak, Rekomendasi!',
    ];

    $quickChips = [
        'Rotinya lembut & hangat',
        'Isiannya melimpah',
        'Kemasan rapi & higienis',
        'Pengambilan di toko cepat',
    ];

    $hasValidationError = (string) old('review_order_id') === (string) $order->id
        && ($errors->has('rating') || $errors->has('body'));

    $existingReview = $order->review;
    $isSubmitted = $existingReview !== null;

    $selectedRating = (int) (
        (string) old('review_order_id') === (string) $order->id
            ? old('rating', $existingReview?->rating ?? 5)
            : ($existingReview?->rating ?? 5)
    );
    $selectedRating = min(5, max(1, $selectedRating));

    $selectedBody = (string) (
        (string) old('review_order_id') === (string) $order->id
            ? old('body', $existingReview?->body ?? '')
            : ($existingReview?->body ?? '')
    );

    $drawerId = "du-review-drawer-{$order->id}";
    $textareaId = "du-review-body-{$order->id}";
    $reviewDateWib = $existingReview?->updated_at
        ? $existingReview->updated_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB'
        : null;
@endphp

<div
    class="du-orders-review-card {{ $variant === 'detail' ? 'du-orders-review-card--detail' : '' }} {{ $hasValidationError ? 'is-form-open' : '' }}"
    data-review-card
    data-review-order-id="{{ $order->id }}"
>
    {{-- 1. Compact State Before Form Opens --}}
    @if ($isSubmitted)
        <div class="du-orders-review-submitted">
            <div class="du-orders-review-submitted-top">
                <div class="du-orders-review-product-mini">
                    <div class="du-orders-review-thumb">
                        @if ($primaryThumbUrl)
                            <img src="{{ $primaryThumbUrl }}" alt="{{ $primaryProductName }}" loading="lazy" decoding="async">
                        @else
                            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                        @endif
                    </div>
                    <div class="du-orders-review-product-meta">
                        <div class="du-orders-review-badges-row">
                            <span class="du-orders-review-sent-badge">
                                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>Ulasan Terkirim</span>
                            </span>
                            @if ($reviewDateWib)
                                <span class="du-orders-review-date">{{ $reviewDateWib }}</span>
                            @endif
                        </div>
                        <p class="du-orders-review-product-title">
                            {{ $primaryProductName }}
                            @if ($extraItemsCount > 0)
                                <span class="du-orders-review-extra">+{{ $extraItemsCount }} menu lainnya</span>
                            @endif
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    class="du-orders-review-edit-btn"
                    data-review-toggle
                    aria-expanded="{{ $hasValidationError ? 'true' : 'false' }}"
                    aria-controls="{{ $drawerId }}"
                >
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>Edit Ulasan</span>
                </button>
            </div>

            <div class="du-orders-review-submitted-stars" aria-label="Rating {{ $existingReview->rating }} dari 5 bintang">
                <div class="du-orders-review-static-stars" aria-hidden="true">
                    @for ($star = 1; $star <= 5; $star++)
                        <svg
                            width="16"
                            height="16"
                            viewBox="0 0 24 24"
                            class="du-orders-review-static-star {{ $star <= $existingReview->rating ? 'is-filled' : '' }}"
                        >
                            <path d="M12 2.5l2.92 5.92 6.53.95-4.72 4.6 1.12 6.5L12 17.4l-5.85 3.07 1.12-6.5-4.72-4.6 6.53-.95L12 2.5z" />
                        </svg>
                    @endfor
                </div>
                <span class="du-orders-review-submitted-label">{{ $ratingLabels[$existingReview->rating] ?? '' }}</span>
            </div>

            <blockquote class="du-orders-review-quote">
                “{{ $existingReview->body }}”
            </blockquote>
        </div>
    @else
        <div class="du-orders-review-prompt">
            <div class="du-orders-review-product-mini">
                <div class="du-orders-review-thumb">
                    @if ($primaryThumbUrl)
                        <img src="{{ $primaryThumbUrl }}" alt="{{ $primaryProductName }}" loading="lazy" decoding="async">
                    @else
                        <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    @endif
                </div>
                <div class="du-orders-review-product-meta">
                    <p class="du-orders-review-prompt-eyebrow">Bagikan Pengalaman Anda</p>
                    <p class="du-orders-review-product-title">
                        {{ $primaryProductName }}
                        @if ($extraItemsCount > 0)
                            <span class="du-orders-review-extra">+{{ $extraItemsCount }} menu lainnya</span>
                        @endif
                    </p>
                    <p class="du-orders-review-prompt-sub">Bagaimana rasa roti &amp; layanan pengambilan di Toko Dapur Unda?</p>
                </div>
            </div>

            <button
                type="button"
                class="du-orders-review-trigger-btn"
                data-review-toggle
                aria-expanded="{{ $hasValidationError ? 'true' : 'false' }}"
                aria-controls="{{ $drawerId }}"
            >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 2.5l2.92 5.92 6.53.95-4.72 4.6 1.12 6.5L12 17.4l-5.85 3.07 1.12-6.5-4.72-4.6 6.53-.95L12 2.5z" />
                </svg>
                <span>Tulis Ulasan</span>
            </button>
        </div>
    @endif

    {{-- 2. Smooth Expandable Review Form Drawer --}}
    <div
        id="{{ $drawerId }}"
        class="du-orders-review-drawer"
        aria-hidden="{{ $hasValidationError ? 'false' : 'true' }}"
        @if (! $hasValidationError) inert @endif
        data-review-drawer
    >
        <div class="du-orders-review-drawer-inner">
            <form method="POST" action="{{ route('orders.reviews.store', $order) }}" class="du-orders-review-form">
                @csrf
                @method('PUT')
                <input type="hidden" name="review_order_id" value="{{ $order->id }}">

                {{-- Context Header --}}
                <div class="du-orders-review-form-header">
                    <div class="du-orders-review-form-context">
                        <div class="du-orders-review-thumb du-orders-review-thumb--sm">
                            @if ($primaryThumbUrl)
                                <img src="{{ $primaryThumbUrl }}" alt="{{ $primaryProductName }}" loading="lazy" decoding="async">
                            @else
                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                            @endif
                        </div>
                        <div>
                            <span class="du-orders-review-order-pill">Pesanan #{{ $order->id }}</span>
                            <h4 class="du-orders-review-form-title">
                                {{ $primaryProductName }}
                                @if ($extraItemsCount > 0)
                                    <span class="du-orders-review-extra">+{{ $extraItemsCount }} menu lainnya</span>
                                @endif
                            </h4>
                        </div>
                    </div>
                </div>

                {{-- Interactive 1-5 Star Rating Widget --}}
                <fieldset class="du-orders-review-fieldset">
                    <legend class="du-orders-review-legend">Penilaian Anda</legend>
                    <div class="du-orders-review-rating-row">
                        <div class="du-orders-review-stars" data-review-stars>
                            @for ($rating = 1; $rating <= 5; $rating++)
                                <label
                                    class="du-orders-review-star-label {{ $rating <= $selectedRating ? 'is-active' : '' }}"
                                    data-star-value="{{ $rating }}"
                                    data-star-text="{{ $ratingLabels[$rating] }}"
                                    title="{{ $rating }} Bintang — {{ $ratingLabels[$rating] }}"
                                >
                                    <input
                                        type="radio"
                                        name="rating"
                                        value="{{ $rating }}"
                                        class="du-orders-review-star-input"
                                        @checked($selectedRating === $rating)
                                    >
                                    <svg viewBox="0 0 24 24" class="du-orders-review-star-icon" aria-hidden="true">
                                        <path d="M12 2.5l2.92 5.92 6.53.95-4.72 4.6 1.12 6.5L12 17.4l-5.85 3.07 1.12-6.5-4.72-4.6 6.53-.95L12 2.5z" />
                                    </svg>
                                </label>
                            @endfor
                        </div>
                        <span class="du-orders-review-rating-label" data-review-rating-label>
                            {{ $ratingLabels[$selectedRating] }}
                        </span>
                    </div>
                    @if ($hasValidationError)
                        @error('rating')<p class="du-orders-review-error">{{ $message }}</p>@enderror
                    @endif
                </fieldset>

                {{-- Quick-Tag Interactive Chips --}}
                <div class="du-orders-review-chips-wrap">
                    <span class="du-orders-review-chips-label">Kesan cepat (klik untuk menambahkan):</span>
                    <div class="du-orders-review-chips">
                        @foreach ($quickChips as $chip)
                            <button
                                type="button"
                                class="du-orders-review-chip"
                                data-review-chip="{{ $chip }}"
                            >
                                + {{ $chip }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Modern Textarea & Live Character Counter --}}
                <div class="du-orders-review-field">
                    <label for="{{ $textareaId }}" class="du-orders-review-legend">Ceritakan Pengalaman Anda</label>
                    <div class="du-orders-review-textarea-wrap">
                        <textarea
                            id="{{ $textareaId }}"
                            name="body"
                            rows="4"
                            required
                            minlength="10"
                            maxlength="500"
                            class="du-orders-review-textarea"
                            placeholder="Ceritakan rasa roti, tekstur, atau pengalaman ambil pesanan di Toko Dapur Unda..."
                            data-review-textarea
                        >{{ $selectedBody }}</textarea>
                        <div class="du-orders-review-textarea-footer">
                            <span class="du-orders-review-hint">Minimal 10 karakter</span>
                            <span class="du-orders-review-counter" data-review-counter>
                                {{ mb_strlen($selectedBody) }} / 500 karakter
                            </span>
                        </div>
                    </div>
                    @if ($hasValidationError)
                        @error('body')<p class="du-orders-review-error">{{ $message }}</p>@enderror
                    @endif
                </div>

                {{-- Action Buttons --}}
                <div class="du-orders-review-actions">
                    <button type="button" class="du-orders-review-cancel-btn" data-review-cancel>
                        Batal
                    </button>
                    <button type="submit" class="du-orders-review-submit-btn">
                        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>{{ $isSubmitted ? 'Perbarui Ulasan' : 'Kirim Ulasan' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
