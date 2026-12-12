@extends('layouts.admin')

@section('title', 'Kelola Customer — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-customers.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-customers.js') }}" defer></script>
@endpush

@section('content')
    <div class="admin-page-heading">
        <div>
            <h1>Kelola Customer</h1>
            <p>Pantau akun pelanggan, riwayat aktivitas pesanan, status keaktifan akun, serta bantuan pembaruan profil dan kata sandi.</p>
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

    <section class="du-admin-cust-summary-grid" aria-label="Ringkasan akun customer">
        <article
            class="du-admin-cust-summary-card du-admin-cust-summary-card--interactive {{ $status === 'all' ? 'is-active' : '' }}"
            role="button"
            tabindex="0"
            data-customer-status-card="all"
            aria-pressed="{{ $status === 'all' ? 'true' : 'false' }}"
        >
            <span class="du-admin-cust-summary-label">Total Customer</span>
            <strong class="du-admin-cust-summary-value">{{ number_format($totalCustomers) }} <small>Akun</small></strong>
            <p class="du-admin-cust-summary-desc">Seluruh akun pelanggan terdaftar</p>
            <span class="du-admin-cust-summary-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </span>
        </article>
        <article
            class="du-admin-cust-summary-card du-admin-cust-summary-card--interactive {{ $status === 'active' ? 'is-active' : '' }}"
            role="button"
            tabindex="0"
            data-customer-status-card="active"
            aria-pressed="{{ $status === 'active' ? 'true' : 'false' }}"
        >
            <span class="du-admin-cust-summary-label">Customer Aktif</span>
            <strong class="du-admin-cust-summary-value">{{ number_format($activeCustomers) }} <small>Akun</small></strong>
            <p class="du-admin-cust-summary-desc">Akun aktif dan dapat berbelanja</p>
            <span class="du-admin-cust-summary-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <polyline points="16 11 18 13 22 9"></polyline>
                </svg>
            </span>
        </article>
        <article
            class="du-admin-cust-summary-card du-admin-cust-summary-card--interactive {{ $status === 'inactive' ? 'is-active' : '' }}"
            role="button"
            tabindex="0"
            data-customer-status-card="inactive"
            aria-pressed="{{ $status === 'inactive' ? 'true' : 'false' }}"
        >
            <span class="du-admin-cust-summary-label">Customer Nonaktif</span>
            <strong class="du-admin-cust-summary-value">{{ number_format($inactiveCustomers) }} <small>Akun</small></strong>
            <p class="du-admin-cust-summary-desc">Akun dinonaktifkan sementara oleh admin</p>
            <span class="du-admin-cust-summary-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <line x1="17" y1="8" x2="22" y2="13"></line>
                    <line x1="22" y1="8" x2="17" y2="13"></line>
                </svg>
            </span>
        </article>
    </section>

    <section class="du-admin-cust-filter-panel" aria-label="Pencarian dan filter status customer">
        <form class="du-admin-cust-filter-form" method="GET" action="{{ route('admin.customers.index') }}" data-customers-filter-form>
            <div class="du-admin-cust-search-group">
                <label class="admin-search-field du-admin-cust-search-field">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        maxlength="100"
                        autocomplete="off"
                        placeholder="Cari nama, email, atau nomor WhatsApp..."
                        aria-label="Cari nama, email, atau nomor WhatsApp"
                        data-customers-search-input
                    >
                    <button
                        type="button"
                        class="du-admin-cust-search-clear {{ $search !== '' ? 'is-visible' : '' }}"
                        aria-label="Hapus pencarian"
                        title="Hapus pencarian"
                        data-customers-search-clear
                    >
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"></path></svg>
                    </button>
                </label>
            </div>
            <div class="du-admin-cust-filter-controls">
                <label class="du-admin-cust-select">
                    <span class="sr-only">Filter status akun</span>
                    <select name="status" aria-label="Filter status akun" data-customers-status-select>
                        <option value="all" @selected($status === 'all')>Semua Status</option>
                        <option value="active" @selected($status === 'active')>Aktif</option>
                        <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                    </select>
                </label>
                <label class="du-admin-cust-select">
                    <span class="sr-only">Urutkan customer</span>
                    <select name="sort" aria-label="Urutkan customer" data-customers-sort-select>
                        <option value="latest" @selected($sort === 'latest')>Urutkan: Terbaru</option>
                        <option value="oldest" @selected($sort === 'oldest')>Terlama</option>
                        <option value="spent_desc" @selected($sort === 'spent_desc')>Total Belanja Tertinggi</option>
                        <option value="orders_desc" @selected($sort === 'orders_desc')>Pesanan Terbanyak</option>
                        <option value="name_asc" @selected($sort === 'name_asc')>Nama (A–Z)</option>
                    </select>
                </label>
            </div>
        </form>
    </section>

    <div id="customers-table-container" class="du-admin-cust-table-container" data-customers-table-container aria-live="polite">
        @include('admin.customers.partials.customer-list')
    </div>
@endsection
