@props([
    'method' => null,
    'size' => 'md',
])

@php
    $normalized = strtolower(trim((string) $method));
    $sizeClass = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';

    $meta = match (true) {
        $normalized === 'qris' => [
            'src' => 'images/payments/qris.svg',
            'label' => 'QRIS',
            'width' => 300,
            'height' => 111,
        ],
        in_array($normalized, ['bri_va', 'bri', 'bri virtual account', 'transfer bri'], true) => [
            'src' => 'images/payments/bri.svg',
            'label' => 'BRI Virtual Account',
            'width' => 512,
            'height' => 192,
        ],
        in_array($normalized, ['tunai', 'cash', 'cod', 'tunai_di_toko', 'tunai di toko'], true) => [
            'src' => 'images/payments/tunai.svg',
            'label' => 'Tunai',
            'width' => 64,
            'height' => 44,
        ],
        default => null,
    };

    $fallbackLabel = filled($method) ? ucfirst(str_replace('_', ' ', (string) $method)) : '-';
@endphp

@if ($meta)
    <span {{ $attributes->merge(['class' => "du-pay-badge du-pay-badge--{$sizeClass}"]) }} title="{{ $meta['label'] }}">
        <img
            src="{{ asset($meta['src']) }}"
            alt="{{ $meta['label'] }}"
            title="{{ $meta['label'] }}"
            width="{{ $meta['width'] }}"
            height="{{ $meta['height'] }}"
            loading="lazy"
            decoding="async"
        >
    </span>
@else
    <span {{ $attributes->merge(['class' => "du-pay-badge du-pay-badge--{$sizeClass} du-pay-badge--fallback"]) }} title="{{ $fallbackLabel }}">
        {{ $fallbackLabel }}
    </span>
@endif
