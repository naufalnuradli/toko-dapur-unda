# Architecture Map - Toko Dapur Unda

## Tech Stack

- **Backend:** Laravel (PHP) + MySQL (Laragon)
- **Frontend:** Laravel Blade, Tailwind CSS, Vanilla JavaScript
- **Payment Gateway:** Xendit (`XenditService`, `XenditCallbackController`) & Tunai di Toko _(Catatan: `MidtransService` & `MidtransNotificationController` adalah legacy, fokus pembayaran saat ini memakai Xendit & Tunai)_
- **Stock Management:** `app/Services/OrderStockService.php`
- **PDF Generator:** Cek `composer.json` jika akan menambah/memakai package PDF (misal `barryvdh/laravel-dompdf`)

## Aturan Navigasi File untuk AI Agent (WAJIB)

1. Baca `ARCHITECTURE.md` dan bagian fitur terkait di `PRD.md` sebelum memulai.
2. Buka **HANYA** file yang terdaftar pada modul fitur yang sedang dikerjakan.
3. **DILARANG** scan seluruh proyek (`list_files` di root), membuka folder `vendor/`, `node_modules/`, `storage/`, atau menyentuh file `Midtrans*` kecuali diminta.

---

## Peta File Berdasarkan Modul

### 1. Routing, Middleware & Layout Utama

- `routes/web.php` — Seluruh route customer, Xendit webhook/callback, dan panel admin
- `routes/api.php` — Route API (jika dibutuhkan untuk polling notifikasi)
- `app/Http/Middleware/EnsureAdmin.php` — Proteksi akses halaman admin
- `app/Http/Middleware/ThrottleCustomerLogin.php` & `app/Support/CustomerLoginRateLimiter.php` — Rate limit login customer
- `resources/views/layouts/customer.blade.php` — Layout utama customer
- `resources/views/components/customer/header.blade.php` — Navbar customer (lokasi ikon notifikasi & menu profil)
- `resources/views/components/customer/footer.blade.php` — Footer customer
- `resources/views/layouts/admin.blade.php` — Layout & sidebar/navbar panel admin (lokasi notifikasi pesanan masuk admin)

### 2. Autentikasi & Profil Customer

- `app/Http/Controllers/CustomerAuthController.php` — Login, register, logout customer
- `app/Http/Requests/LoginCustomerRequest.php` & `app/Http/Requests/RegisterCustomerRequest.php` — Validasi auth
- `resources/views/customer/auth/login.blade.php` & `resources/views/customer/auth/register.blade.php` — View login & register
- _(To-Do)_ `app/Http/Controllers/CustomerProfileController.php` & `resources/views/customer/profile/edit.blade.php` — Halaman edit profil customer

### 3. Katalog, Keranjang, Checkout & Pembayaran (Xendit + Tunai)

- `app/Http/Controllers/HomeController.php` — Halaman beranda, katalog produk, & review
- `resources/views/customer/home.blade.php`, `resources/views/customer/products/show.blade.php`, `resources/views/components/customer/home/*` — Tampilan beranda & detail produk
- `resources/views/customer/cart/index.blade.php` — Halaman keranjang belanja
- `app/Http/Controllers/OrderController.php` & `app/Http/Requests/CheckoutRequest.php` — Proses checkout, validasi **1 pesanan aktif**, & pilihan bayar Xendit/Tunai
- `app/Services/XenditService.php` & `app/Http/Controllers/XenditCallbackController.php` — Integrasi invoice & webhook Xendit
- `app/Services/OrderStockService.php` — Pengelolaan stok produk saat order
- `resources/views/customer/checkout.blade.php` — Halaman checkout

### 4. Halaman Pesanan (`/pesanan`) & Struk PDF

- `app/Http/Controllers/CustomerOrderController.php` — Halaman `/pesanan` (Pesanan Aktif, Riwayat Pesanan, & endpoint unduh struk PDF)
- `resources/views/customer/orders/index.blade.php` — View tab Pesanan Aktif & Riwayat Pesanan
- `resources/views/components/customer/home/active-order.blade.php` — Komponen ringkasan pesanan aktif di beranda
- _(To-Do)_ `resources/views/customer/orders/receipt-pdf.blade.php` — Template Blade untuk generate `struk-{nomor_order}.pdf`

### 5. Panel Admin (Dashboard, Pesanan, Produk, & Customer)

- `app/Http/Controllers/Admin/DashboardController.php` & `resources/views/admin/dashboard/index.blade.php` — Dashboard ringkasan admin
- `app/Http/Controllers/Admin/OrderController.php` & `app/Http/Requests/UpdateAdminOrderRequest.php` — Kelola status 4 tahap (`pesanan_masuk` -> `dikemas` -> `siap_diambil` -> `selesai`) & konfirmasi pelunasan tunai
- `resources/views/admin/orders/index.blade.php` & `resources/views/admin/orders/show.blade.php` — Daftar & detail pesanan di panel admin
- `app/Http/Controllers/Admin/ProductController.php`, `app/Http/Requests/StoreProductRequest.php`, `app/Http/Requests/UpdateProductRequest.php` — CRUD produk admin
- `resources/views/admin/products/index.blade.php` & `resources/views/admin/products/form.blade.php` — View manajemen produk
- _(To-Do)_ `app/Http/Controllers/Admin/CustomerController.php` & `resources/views/admin/customers/*` — Manajemen edit profil & nonaktifkan akun customer (`is_active`)

### 6. In-App Notification (Customer & Admin)

- _(To-Do)_ `app/Http/Controllers/NotificationController.php` — Fetch & tandai notifikasi sudah dibaca (Customer & Admin)
- _(To-Do)_ `app/Models/Notification.php` (atau tabel `notifications` Laravel)

### 7. Models & Database

- `app/Models/User.php` — Data customer & admin (perlu kolom `is_active` untuk fitur nonaktifkan akun)
- `app/Models/Product.php` & `app/Models/Review.php` — Produk & ulasan (`app/Http/Requests/StoreReviewRequest.php`)
- `app/Models/Order.php` & `app/Models/OrderItem.php` — Data pesanan & item pesanan
- `database/migrations/` — Cek hanya jika menambah kolom baru (`is_active`) atau tabel `notifications`
