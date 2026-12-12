<section class="du-admin-cust-table-panel" aria-labelledby="customer-list-title">
    <div class="du-admin-cust-table-heading">
        <div>
            <h2 id="customer-list-title">Daftar Akun Customer</h2>
            <p>Hanya akun dengan peran customer yang ditampilkan pada halaman ini.</p>
        </div>
        <span class="du-admin-cust-table-count">Menampilkan {{ $customers->count() }} dari {{ $customers->total() }} customer</span>
    </div>

    @if ($customers->isEmpty())
        <div class="admin-empty-state">
            <h3>Customer tidak ditemukan</h3>
            <p>Coba ubah kata kunci pencarian atau filter status akun yang dipilih.</p>
        </div>
    @else
        <div class="du-admin-cust-table-scroll">
            <table class="du-admin-cust-table du-admin-cust-table--list">
                <colgroup>
                    <col style="width: 24%;">
                    <col style="width: 15%;">
                    <col style="width: 11%;">
                    <col style="width: 13%;">
                    <col style="width: 11%;">
                    <col style="width: 10%;">
                    <col style="width: 16%;">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">Nama Customer</th>
                        <th scope="col">No. WhatsApp</th>
                        <th scope="col">Total Pesanan</th>
                        <th scope="col">Total Belanja</th>
                        <th scope="col">Bergabung</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($customers as $customer)
                        @php
                            $words = preg_split('/\s+/u', trim((string) $customer->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                            $initials = '';
                            foreach (array_slice($words, 0, 2) as $word) {
                                $initials .= mb_strtoupper(mb_substr($word, 0, 1));
                            }
                            $initials = $initials !== '' ? $initials : 'DU';
                            $waMe = \App\Http\Controllers\Admin\AdminCustomerController::formatWhatsappForWaMe($customer->whatsapp);
                        @endphp
                        <tr class="du-cust-row-clickable" data-href="{{ route('admin.customers.show', $customer) }}" tabindex="0">
                            <td>
                                <div class="du-admin-cust-identity">
                                    <span class="du-admin-cust-avatar" aria-hidden="true">
                                        @if ($customer->avatar_url)
                                            <img src="{{ $customer->avatar_url }}" alt="" loading="lazy" decoding="async">
                                        @else
                                            {{ $initials }}
                                        @endif
                                    </span>
                                    <div class="du-admin-cust-identity-copy">
                                        <strong class="du-admin-cust-name">{{ $customer->name }}</strong>
                                        <small class="du-admin-cust-email">{{ $customer->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="du-admin-cust-wa-cell">
                                    <span class="du-admin-cust-wa-number">{{ $customer->whatsapp ?: '-' }}</span>
                                    @if ($waMe)
                                        <a
                                            class="du-admin-cust-wa-btn"
                                            href="https://wa.me/{{ $waMe }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.59 5.95L0 24l6.33-1.66a11.87 11.87 0 0 0 5.73 1.46h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.45-8.42ZM12.07 21.8h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.76.98 1-3.66-.24-.38a9.86 9.86 0 0 1-1.51-5.25c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 0 1 2.9 6.99c0 5.46-4.44 9.9-9.88 9.9Zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/></svg>
                                            Chat WA
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="du-admin-cust-orders-cell">
                                <strong>{{ (int) $customer->completed_orders_count }}</strong>
                                <small>pesanan</small>
                            </td>
                            <td class="du-admin-cust-spent-cell">
                                Rp {{ number_format((int) ($customer->total_spent ?? 0), 0, ',', '.') }}
                            </td>
                            <td class="du-admin-cust-joined-cell">
                                {{ $customer->created_at?->timezone('Asia/Jakarta')->format('d M Y') }}
                            </td>
                            <td>
                                <span class="du-admin-cust-badge {{ $customer->is_active ? 'is-active' : 'is-inactive' }}">
                                    {{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="du-admin-cust-actions">
                                    <a class="du-admin-cust-btn du-admin-cust-btn-primary" href="{{ route('admin.customers.show', $customer) }}">
                                        Detail
                                    </a>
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
                                            {{ $customer->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $customers->withQueryString()->links('vendor.pagination.dapur-unda', ['itemLabel' => 'customer']) }}
    @endif
</section>
