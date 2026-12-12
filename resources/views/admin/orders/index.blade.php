@extends('layouts.admin')

@section('title', 'Kelola Pesanan — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-orders.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-orders.js') }}" defer></script>
@endpush

@section('content')
    <div class="admin-page-heading admin-order-page-heading">
        <div>
            <h1>Kelola Pesanan</h1>
            <p>Kelola alur pemrosesan pesanan pelanggan dari pesanan masuk hingga selesai diambil di outlet secara real-time.</p>
        </div>
    </div>

    @if (session('status'))
        <p class="admin-alert admin-alert-success" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="admin-alert admin-alert-error" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <nav class="admin-order-tabs" aria-label="Filter status pesanan" data-orders-tabs>
        <span class="admin-order-tab-indicator" data-orders-tab-indicator aria-hidden="true"></span>
        @foreach ($statusTabs as $tab)
            <a
                class="admin-order-tab {{ $selectedStatus === $tab['status'] ? 'is-selected' : '' }}"
                href="{{ route('admin.orders.index', array_filter([
                    'status' => $tab['status'],
                    'payment_method' => $selectedPaymentMethod,
                    'date' => $selectedDate,
                    'search' => $search,
                ], fn ($value) => $value !== null && $value !== '')) }}"
                data-order-tab
                data-status="{{ $tab['status'] ?? '' }}"
                @if ($selectedStatus === $tab['status']) aria-current="page" @endif
            >
                {{ $tab['label'] }}
                <span data-order-tab-count>{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </nav>

    <section class="admin-order-filter-panel" aria-label="Pencarian dan filter pesanan">
        <form class="admin-order-filter-form" method="GET" action="{{ route('admin.orders.index') }}" data-orders-filter-form>
            <input type="hidden" name="status" value="{{ $selectedStatus ?? '' }}" data-orders-status-input>
            <div class="admin-order-search-group">
                <label class="admin-search-field admin-order-search-field">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        maxlength="100"
                        autocomplete="off"
                        placeholder="Cari No. Pesanan, nama customer, atau WhatsApp..."
                        aria-label="Cari nomor pesanan, nama customer, atau WhatsApp"
                        data-orders-search-input
                    >
                    <button
                        type="button"
                        class="admin-order-search-clear {{ $search !== '' ? 'is-visible' : '' }}"
                        aria-label="Hapus pencarian"
                        title="Hapus pencarian"
                        data-orders-search-clear
                    >
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"></path></svg>
                    </button>
                </label>
            </div>
            <div class="admin-order-filter-controls">
                <label class="admin-order-select">
                    <span class="sr-only">Metode pembayaran</span>
                    <select name="payment_method" aria-label="Filter metode pembayaran" data-orders-payment-select>
                        <option value="">Semua Metode Pembayaran</option>
                        @foreach ($paymentMethodLabels as $method => $label)
                            <option value="{{ $method }}" @selected($selectedPaymentMethod === $method)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="admin-order-date">
                    <span class="sr-only">Tanggal pesanan</span>
                    <input
                        type="date"
                        name="date"
                        value="{{ $selectedDate }}"
                        placeholder="Filter tanggal..."
                        aria-label="Filter tanggal pesanan"
                        data-orders-date-input
                        onchange="this.setAttribute('value', this.value)"
                    >
                </label>
            </div>
        </form>
    </section>

    <div id="orders-queue-container" class="admin-orders-queue-container" data-orders-queue-container aria-live="polite">
        @include('admin.orders.partials.queue-list')
    </div>
@endsection
