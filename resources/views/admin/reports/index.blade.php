@extends('layouts.admin')

@section('title', 'Laporan Penjualan — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-reports.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-reports.js') }}" defer></script>
@endpush

@php
    $periodTabs = [
        ['key' => 'today', 'label' => 'Hari Ini'],
        ['key' => '7days', 'label' => '7 Hari Terakhir'],
        ['key' => 'month', 'label' => 'Bulan Ini'],
        ['key' => 'all', 'label' => 'Semua'],
    ];
@endphp

@section('content')
    <div class="admin-page-heading admin-report-page-heading">
        <div>
            <h1>Laporan Penjualan</h1>
            <p class="admin-report-subtitle" data-report-period-label>Periode aktif: {{ $periodLabel }}</p>
        </div>

        <div class="admin-report-export-actions">
            <a
                class="admin-report-btn-csv"
                href="{{ route('admin.reports.export.excel', $exportQuery) }}"
                data-report-export-csv
            >
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <path d="M8 13h2"></path>
                    <path d="M8 17h2"></path>
                    <path d="M14 13h2"></path>
                    <path d="M14 17h2"></path>
                </svg>
                <span>Export Excel</span>
            </a>

            <a
                class="admin-report-btn-pdf"
                href="{{ route('admin.reports.export.pdf', $exportQuery) }}"
                data-report-export-pdf
            >
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                <span>Export PDF</span>
            </a>
        </div>
    </div>

    <div
        id="reports-summary-container"
        class="admin-reports-summary-container"
        data-reports-summary-container
        aria-live="polite"
    >
        @include('admin.reports.partials.summary-cards')
    </div>

    <section class="admin-report-filter-bar" aria-label="Filter periode dan metode pembayaran">
        <div class="admin-report-period-tabs" role="tablist" aria-label="Periode cepat" data-report-period-tabs>
            <span class="admin-report-pill-indicator" data-report-pill-indicator aria-hidden="true"></span>
            @foreach ($periodTabs as $tab)
                @php
                    $isActiveTab = $activePeriod === $tab['key'];
                    $tabQuery = array_filter([
                        'period' => $tab['key'],
                        'payment_method' => $selectedPaymentMethod !== '' ? $selectedPaymentMethod : null,
                    ], fn ($value) => $value !== null && $value !== '');
                @endphp
                <a
                    class="admin-report-period-tab {{ $isActiveTab ? 'is-selected' : '' }}"
                    href="{{ route('admin.reports.index', $tabQuery) }}"
                    data-report-period-tab
                    data-period="{{ $tab['key'] }}"
                    @if ($isActiveTab) aria-current="page" @endif
                >
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </div>

        <form
            class="admin-report-filter-controls"
            method="GET"
            action="{{ route('admin.reports.index') }}"
            data-report-filter-form
        >
            <input type="hidden" name="period" value="{{ $activePeriod }}" data-report-period-input>

            <label class="admin-report-date-field">
                <span>Dari Tanggal</span>
                <input
                    type="date"
                    name="start_date"
                    value="{{ $startDate ?? '' }}"
                    aria-label="Dari tanggal"
                    data-report-start-date
                >
            </label>

            <label class="admin-report-date-field">
                <span>Sampai Tanggal</span>
                <input
                    type="date"
                    name="end_date"
                    value="{{ $endDate ?? '' }}"
                    aria-label="Sampai tanggal"
                    data-report-end-date
                >
            </label>

            <label class="admin-report-select-field">
                <span>Metode Pembayaran</span>
                <select name="payment_method" aria-label="Filter metode pembayaran" data-report-payment-select>
                    @foreach ($filterPaymentOptions as $methodValue => $methodLabel)
                        <option value="{{ $methodValue }}" @selected($selectedPaymentMethod === $methodValue)>
                            {{ $methodLabel }}
                        </option>
                    @endforeach
                </select>
            </label>
        </form>
    </section>

    <div
        id="reports-table-container"
        class="admin-reports-table-container"
        data-reports-table-container
        aria-live="polite"
    >
        @include('admin.reports.partials.transactions-table')
    </div>
@endsection
