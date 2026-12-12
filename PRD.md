# Product Requirements Document (PRD) - Toko Dapur Unda

## 1. Ringkasan Produk & Tujuan

- **Nama Proyek:** Toko Dapur Unda (Sistem Pemesanan Roti Self-Pickup)
- **Deskripsi:** Aplikasi web e-commerce pemesanan roti siap kemas (_ready-stock_, bukan dimasak _made-to-order_) berbasis **Self-Pickup Only** (pelanggan mengambil pesanan langsung di toko, tanpa layanan kurir/ongkir).
- **Tujuan Utama:** Menggantikan pemesanan manual via WhatsApp/nota kertas menjadi sistem pemesanan mandiri yang terstruktur, memiliki status pengemasan yang transparan, mendukung pembayaran digital on-page via Midtrans Core API (QRIS & BRI Virtual Account) maupun tunai di toko, serta menghasilkan struk PDF otomatis.

---

## 2. Target Pengguna

1. **Customer (Pelanggan Lokal):** Pembeli di sekitar area toko yang ingin memesan roti, memantau status pengemasan agar tidak perlu antre di toko, dan menyimpan bukti transaksi berupa struk PDF.
2. **Admin Toko (Pengelola UMKM):** Pemilik/staf toko yang mengelola katalog roti, memproses antrean pengemasan pesanan, mengonfirmasi pelunasan pembayaran tunai, dan mengelola akun pelanggan.

---

## 3. Aturan Bisnis Inti (WAJIB DIPATUHI)

1. **Single Active Order (1 Pesanan Aktif per Customer):**
    - Customer hanya diperbolehkan memiliki **maksimal 1 pesanan aktif** dalam satu waktu (status `pesanan_masuk`, `dikemas`, atau `siap_diambil`).
    - Selama masih memiliki pesanan aktif, customer tidak dapat melakukan checkout pesanan baru hingga pesanan tersebut berstatus `selesai`.
2. **No Customer Cancellation:**
    - Customer **tidak memiliki** fitur atau tombol untuk membatalkan pesanan setelah order dibuat.
3. **Self-Pickup Only:**
    - Seluruh pesanan diambil langsung di toko. Tidak ada perhitungan ongkos kirim, pilihan kurir, atau input alamat pengiriman.
4. **4 Status Pesanan Tetap:**
    - Alur status berurutan secara ketat: `pesanan_masuk` -> `dikemas` -> `siap_diambil` -> `selesai`.
5. **Aturan Pembayaran (Midtrans Core API & Tunai):**
    - **Midtrans Core API (QRIS & BRI Virtual Account On-Page):** Transaksi dibuat langsung saat checkout melalui endpoint Core API (`POST /charge`) dan ditampilkan langsung di halaman pembayaran internal aplikasi (`/pesanan/{order}/qris` atau `/pesanan/{order}/va`) tanpa redirect ke halaman eksternal. Sistem memverifikasi status pelunasan melalui _auto-polling_ (setiap 4 detik) dan tombol cek status manual ke Midtrans Status API (`GET /{id}/status`) hingga berstatus `paid` dan masuk ke `pesanan_masuk`.
    - **Tunai di Toko:** Order tunai langsung masuk ke sistem dengan status `pesanan_masuk` (status pembayaran: `unpaid` / belum lunas). Saat pesanan berstatus `siap_diambil` dan customer membayar di kasir, **Admin wajib mengonfirmasi pelunasan pembayaran terlebih dahulu** sebelum status pesanan dapat diubah menjadi `selesai`.

---

## 4. Spesifikasi Fitur & Acceptance Criteria

### Modul A: Revisi Halaman Pesanan (`/pesanan`) & Unduh Struk PDF _(Selesai)_

- **Tab Pesanan Aktif:**
    - Menampilkan langsung seluruh detail pesanan aktif secara penuh (tanpa perlu klik kartu/modal tambahan) jika customer memiliki order berstatus `pesanan_masuk`, `dikemas`, atau `siap_diambil` (termasuk tombol lanjut bayar on-page jika pembayaran QRIS/BRI VA masih `pending`).
    - Menampilkan nomor order, tanggal/waktu pesan, badge status terkini, daftar item roti (nama, qty, harga satuan, subtotal), total pembayaran, metode & status pembayaran (Lunas / Menunggu Pembayaran / Bayar Tunai di Toko), serta tombol **"Unduh Struk (PDF)"**.
    - Jika tidak ada pesanan aktif, tampilkan _empty state_ beserta tombol CTA menuju katalog menu.
- **Tab Riwayat Pesanan:**
    - Menampilkan daftar pesanan berstatus `selesai` dalam tampilan **ringkas** (nomor order, tanggal, total harga, badge `Selesai`).
    - Detail lengkap pesanan baru terbuka ketika kartu/baris riwayat diklik (expandable/accordion atau modal detail), yang di dalamnya memuat rincian item, info pembayaran, serta tombol **"Unduh Struk (PDF)"**.
- **Fitur Unduh Struk PDF:**
    - Tersedia di detail pesanan pada tab **Pesanan Aktif** maupun tab **Riwayat Pesanan**.
    - Mengunduh file `struk-{nomor_order}.pdf` berisi: Nama Toko (_Toko Dapur Unda_), Nomor Order, Tanggal Transaksi, Nama Customer, Daftar Item & Harga, Total Bayar, Metode Pembayaran, dan Status Pembayaran (`LUNAS` / `BELUM LUNAS - TUNAI DI TOKO`).

### Modul B: In-App Notification (Customer & Admin) _(Selesai)_

- **Notifikasi Customer:**
    - Muncul ikon lonceng di navbar (`components/customer/header.blade.php`) dengan badge jumlah notifikasi yang belum dibaca.
    - Terpicu otomatis saat status pesanan berubah (`pesanan_masuk` -> `dikemas` -> `siap_diambil` -> `selesai`) dan saat pembayaran Midtrans (QRIS / BRI VA) berhasil dikonfirmasi.
    - Klik notifikasi menandai sebagai sudah dibaca dan mengarahkan customer ke `/pesanan`.
- **Notifikasi Admin:**
    - Muncul ikon/indikator notifikasi di layout admin (`layouts/admin.blade.php`).
    - Terpicu otomatis saat ada pesanan baru masuk (`pesanan_masuk`) baik dari Midtrans (QRIS / BRI VA) maupun Tunai.
    - Klik notifikasi menandai sudah dibaca dan mengarahkan admin ke detail order terkait (`/admin/orders/{id}`).

### Modul C: Halaman Profil Customer _(Selesai)_

- Customer dapat mengakses halaman profil untuk melihat dan memperbarui data diri (Nama Lengkap, Nomor WhatsApp/Telepon, dan Ubah Password).
- Email/username mengikuti aturan unik database agar tidak bentrok dengan akun lain.

### Modul D: Manajemen Akun Customer di Panel Admin _(Selesai)_

- Admin memiliki menu daftar customer untuk melihat data pelanggan terdaftar.
- Admin dapat mengedit informasi dasar customer (nama, nomor telepon).
- Admin dapat mengubah status aktif akun customer (`is_active`: aktif / nonaktif).
- Customer dengan status `is_active = false` ditolak saat mencoba login dan mendapat pesan bahwa akun dinonaktifkan oleh admin.

---

## 5. Daftar Fitur Eksisting (Sudah Berjalan)

- Autentikasi customer (Register, Login, Logout + rate limiter + validasi `is_active`).
- Katalog produk roti, halaman detail produk, dan ulasan/review produk.
- Keranjang belanja (`cart`) dan checkout _self-pickup_.
- Integrasi Midtrans Core API On-Page (`MidtransService`: QRIS & BRI Virtual Account, pengecekan status otomatis/manual, serta endpoint notifikasi cadangan `MidtransNotificationController`).
- Pengurangan/pengelolaan stok otomatis (`OrderStockService`).
- Panel Admin lengkap: Dashboard ringkasan, Laporan Pendapatan Harian, CRUD Produk, Manajemen Pesanan Admin, dan Manajemen Akun Customer.
