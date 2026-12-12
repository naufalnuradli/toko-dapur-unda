@extends('layouts.admin')

@section('title', 'Detail Customer — Dapur Unda')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-customers.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-customers.js') }}" defer></script>
@endpush

@php
    $orderStatusLabels = [
        \App\Models\Order::STATUS_AWAITING_PAYMENT => 'Menunggu Pembayaran',
        \App\Models\Order::STATUS_AWAITING_PROCESSING => 'Pesanan Masuk',
        \App\Models\Order::STATUS_PACKAGED => 'Dikemas',
        \App\Models\Order::STATUS_READY_FOR_PICKUP => 'Siap Diambil',
        \App\Models\Order::STATUS_COMPLETED => 'Selesai',
        \App\Models\Order::STATUS_CANCELLED => 'Dibatalkan',
    ];
    $statusClassFor = static fn (string $orderStatus): string => match ($orderStatus) {
        \App\Models\Order::STATUS_AWAITING_PAYMENT => 'is-awaiting-payment',
        \App\Models\Order::STATUS_AWAITING_PROCESSING => 'is-awaiting-processing',
        \App\Models\Order::STATUS_PACKAGED => 'is-packaged',
        \App\Models\Order::STATUS_READY_FOR_PICKUP => 'is-ready',
        \App\Models\Order::STATUS_COMPLETED => 'is-completed',
        default => 'is-cancelled',
    };
@endphp

@section('content')
    <div class="du-admin-cust-detail-page">
    <div class="admin-page-heading admin-order-page-heading">
        <div>
            <p class="admin-eyebrow">Kelola Customer</p>
            <h1>Detail &amp; Pengaturan Customer</h1>
            <p>Kelola identitas, pantau transaksi, hubungi via WhatsApp, atau atur ulang password akun pelanggan.</p>
        </div>
        <a class="admin-button du-admin-cust-back-btn" href="{{ route('admin.customers.index') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M19 12H5"></path>
                <path d="m12 19-7-7 7-7"></path>
            </svg>
            <span>Kembali ke Daftar Customer</span>
        </a>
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

    <div class="du-admin-cust-detail-grid">
        <section class="du-admin-cust-card" aria-labelledby="customer-identity-title">
            <div class="du-admin-cust-card-head">
                <h2 id="customer-identity-title">Identitas Customer</h2>
                <span class="du-admin-cust-badge {{ $customer->is_active ? 'is-active' : 'is-inactive' }}">
                    {{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            <div class="du-admin-cust-profile-top">
                <span class="du-admin-cust-avatar is-large" aria-hidden="true">
                    @if ($customer->avatar_url)
                        <img src="{{ $customer->avatar_url }}" alt="" loading="lazy" decoding="async">
                    @else
                        {{ $customerInitials }}
                    @endif
                </span>
                <div class="du-admin-cust-profile-meta">
                    <h3>{{ $customer->name }}</h3>
                    <p>{{ $customer->email }}</p>
                </div>
            </div>

            <dl class="du-admin-cust-meta-list">
                <div>
                    <dt>Nomor WhatsApp</dt>
                    <dd>{{ $customer->whatsapp ?: '-' }}</dd>
                </div>
                <div>
                    <dt>Bergabung Sejak</dt>
                    <dd>{{ $customer->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd>
                </div>
            </dl>

            <div class="du-admin-cust-profile-actions">
                @if ($waMeNumber)
                    <a
                        class="du-admin-cust-wa-btn"
                        href="https://wa.me/{{ $waMeNumber }}"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.59 5.95L0 24l6.33-1.66a11.87 11.87 0 0 0 5.73 1.46h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.45-8.42ZM12.07 21.8h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.76.98 1-3.66-.24-.38a9.86 9.86 0 0 1-1.51-5.25c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 0 1 2.9 6.99c0 5.46-4.44 9.9-9.88 9.9Zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/></svg>
                        Chat WhatsApp
                    </a>
                @endif

                <form
                    method="POST"
                    action="{{ route('admin.customers.toggle-status', $customer) }}"
                    data-du-admin-cust-confirm="{{ $customer->is_active ? 'Nonaktifkan akun customer ' . $customer->name . '? Customer tidak akan dapat login sampai diaktifkan kembali.' : 'Aktifkan kembali akun customer ' . $customer->name . '?' }}"
                >
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="du-admin-cust-btn {{ $customer->is_active ? 'du-admin-cust-btn-danger' : 'du-admin-cust-btn-success' }}"
                    >
                        {{ $customer->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                    </button>
                </form>
            </div>
        </section>

        <section class="du-admin-cust-card" aria-labelledby="customer-activity-title">
            <div class="du-admin-cust-card-head">
                <h2 id="customer-activity-title">Ringkasan Aktivitas</h2>
            </div>

            <div class="du-admin-cust-stats-row">
                <div class="du-admin-cust-stat-box">
                    <span>Pesanan Selesai</span>
                    <strong>{{ $completedOrdersCount }} pesanan</strong>
                </div>
                <div class="du-admin-cust-stat-box">
                    <span>Total Transaksi</span>
                    <strong>Rp {{ number_format($totalSpent, 0, ',', '.') }}</strong>
                </div>
            </div>

            @if ($activeOrder)
                @php
                    $activeOrderNumber = '#ORD-'.$activeOrder->created_at->timezone('Asia/Jakarta')->format('Ym').'-'.str_pad((string) $activeOrder->id, 4, '0', STR_PAD_LEFT);
                @endphp
                <div class="du-admin-cust-active-order">
                    <div class="du-admin-cust-active-order-head">
                        <strong>Pesanan Aktif Saat Ini</strong>
                        <span class="admin-order-status {{ $statusClassFor($activeOrder->order_status) }}">{{ $orderStatusLabels[$activeOrder->order_status] ?? $activeOrder->order_status }}</span>
                    </div>
                    <p>{{ $activeOrderNumber }} · Rp {{ number_format($activeOrder->total_amount, 0, ',', '.') }} ({{ $activeOrder->items->count() }} produk)</p>
                    <a class="du-admin-cust-active-order-link" href="{{ route('admin.orders.show', $activeOrder) }}">
                        Lihat Detail Pesanan →
                    </a>
                </div>
            @else
                <div class="du-admin-cust-stat-box">
                    <span>Pesanan Aktif</span>
                    <strong>Tidak ada pesanan aktif saat ini</strong>
                </div>
            @endif
        </section>
    </div>

    <div class="du-admin-cust-detail-grid">
        <section class="du-admin-cust-card" aria-labelledby="customer-edit-title">
            <div class="du-admin-cust-card-head">
                <h2 id="customer-edit-title">Edit Informasi Dasar Customer</h2>
            </div>

            <form class="du-admin-cust-form-grid" method="POST" action="{{ route('admin.customers.update', $customer) }}">
                @csrf
                @method('PUT')

                <div class="du-admin-cust-field">
                    <label for="cust-name">Nama Lengkap</label>
                    <input id="cust-name" type="text" name="name" value="{{ old('name', $customer->name) }}" required maxlength="255">
                    @error('name')
                        <span class="du-admin-cust-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="du-admin-cust-field">
                    <label for="cust-email">Alamat Email</label>
                    <input id="cust-email" type="email" name="email" value="{{ old('email', $customer->email) }}" required maxlength="255">
                    @error('email')
                        <span class="du-admin-cust-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="du-admin-cust-field">
                    <label for="cust-whatsapp">Nomor WhatsApp</label>
                    <input id="cust-whatsapp" type="text" name="whatsapp" value="{{ old('whatsapp', $customer->whatsapp) }}" required maxlength="16" placeholder="081234567890">
                    @error('whatsapp')
                        <span class="du-admin-cust-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <button type="submit" class="du-admin-cust-btn du-admin-cust-btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </section>

        <section class="du-admin-cust-card" aria-labelledby="customer-reset-password-title">
            <div class="du-admin-cust-card-head">
                <h2 id="customer-reset-password-title">Reset Password Manual</h2>
            </div>

            <form class="du-admin-cust-form-grid" method="POST" action="{{ route('admin.customers.reset-password', $customer) }}">
                @csrf
                @method('PATCH')

                <div class="du-admin-cust-field">
                    <label for="cust-new-password">Password Baru (min. 8 karakter)</label>
                    <div class="du-admin-cust-password-wrap">
                        <input id="cust-new-password" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
                        <button
                            type="button"
                            class="du-admin-cust-eye-btn"
                            data-du-admin-cust-password-toggle="cust-new-password"
                            aria-label="Tampilkan password"
                            aria-pressed="false"
                        >
                            <svg class="du-admin-cust-eye-open" aria-hidden="true" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            <svg class="du-admin-cust-eye-closed" aria-hidden="true" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                        </button>
                    </div>
                    @error('password')
                        <span class="du-admin-cust-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="du-admin-cust-field">
                    <label for="cust-new-password-confirm">Konfirmasi Password Baru</label>
                    <div class="du-admin-cust-password-wrap">
                        <input id="cust-new-password-confirm" type="password" name="password_confirmation" required minlength="8" maxlength="72" autocomplete="new-password">
                        <button
                            type="button"
                            class="du-admin-cust-eye-btn"
                            data-du-admin-cust-password-toggle="cust-new-password-confirm"
                            aria-label="Tampilkan password"
                            aria-pressed="false"
                        >
                            <svg class="du-admin-cust-eye-open" aria-hidden="true" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            <svg class="du-admin-cust-eye-closed" aria-hidden="true" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                        </button>
                    </div>
                    @error('password_confirmation')
                        <span class="du-admin-cust-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <button type="submit" class="du-admin-cust-btn du-admin-cust-btn-primary">Reset Password</button>
                </div>
            </form>
        </section>
    </div>

    <section class="du-admin-cust-table-panel" aria-labelledby="customer-orders-title">
        <div class="du-admin-cust-table-heading">
            <div>
                <h2 id="customer-orders-title">Riwayat Pesanan Customer</h2>
                <p>Daftar seluruh pesanan yang pernah dibuat oleh {{ $customer->name }}.</p>
            </div>
            <span class="du-admin-cust-table-count">Total {{ $orders->total() }} pesanan</span>
        </div>

        @if ($orders->isEmpty())
            <div class="admin-empty-state">
                <h3>Belum ada pesanan</h3>
                <p>Customer ini belum pernah melakukan pemesanan.</p>
            </div>
        @else
            <div class="du-admin-cust-table-scroll">
                <table class="du-admin-cust-table du-admin-cust-table--history">
                    <thead>
                        <tr>
                            <th scope="col">No. Pesanan</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Produk</th>
                            <th scope="col">Total</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php
                                $orderNumber = '#ORD-'.$order->created_at->timezone('Asia/Jakarta')->format('Ym').'-'.str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
                                $statusClass = $statusClassFor($order->order_status);
                            @endphp
                            <tr>
                                <td>
                                    <a class="admin-order-number" href="{{ route('admin.orders.show', $order) }}">
                                        {{ $orderNumber }}
                                    </a>
                                </td>
                                <td>{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</td>
                                <td>
                                    {{ $order->items->count() }} produk
                                </td>
                                <td><strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong></td>
                                <td>
                                    <span class="admin-order-status {{ $statusClass }}">
                                        {{ $orderStatusLabels[$order->order_status] ?? $order->order_status }}
                                    </span>
                                </td>
                                <td>
                                    <a class="du-admin-cust-btn" href="{{ route('admin.orders.show', $order) }}">Lihat Order</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination du-admin-cust-pagination">
                <p>Menampilkan {{ $orders->firstItem() }}–{{ $orders->lastItem() }} dari {{ $orders->total() }} pesanan</p>
                {{ $orders->links() }}
            </div>
        @endif
    </section>
    </div>
@endsection
