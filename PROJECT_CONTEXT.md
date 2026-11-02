# Project Context

## Project

Toko Dapur Unda is a customer-facing bakery ordering website. The repository currently implements a Laravel-rendered customer storefront and a browser-side cart prototype.

- Runtime observed: PHP 8.5.10; `composer.json` requires PHP `^8.3`.
- Installed framework: Laravel 13.39.0.
- Frontend: Blade, HTML, project CSS/JavaScript, Vite, and Tailwind CSS 4 dependencies. Customer pages primarily use hand-written styles in `public/css`, not Tailwind utility classes.
- Current top-level areas: `app/` (application code), `routes/`, `resources/views/` (Blade), `public/css/` and `public/js/` (customer assets), `database/migrations/`, `tests/`, and `resources/css/` / `resources/js/` (Vite entry points).

## Architecture and routes

- Server-rendered Laravel application; current customer routes are in `routes/web.php`. There is no customer API implementation in the inspected route set.
- `resources/views/layouts/customer.blade.php` is the shared customer layout, with reusable header and footer components under `resources/views/components/customer/`.
- The customer pages are `resources/views/customer/home.blade.php`, `products/show.blade.php`, `cart/index.blade.php`, `auth/login.blade.php`, and `auth/register.blade.php`.
- `App\Support\ProductCatalog` provides the current hardcoded catalog and product data. `CustomerAuthController` handles customer registration, login, and logout.
- Customer-specific styles and scripts are under `public/css/` and `public/js/`; the shared/home script also implements responsive navigation behavior.
- Route surface: `/`, `/produk/{slug}`, `/keranjang`, `/login`, `/register`, and authenticated `POST /logout`. Login and registration POST routes use guest middleware; logout uses auth middleware. Checkout is not a separate working route.

## Feature status

### Implemented

- Customer homepage and product detail pages backed by a static catalog of six products.
- Catalog search/filter interactions and responsive shared customer navigation.
- Product quantity controls and a cart UI with quantity, stock, subtotal, and total display.
- Customer registration, login, and logout using Laravel's web/session authentication. Registration validates and normalizes email and Indonesian WhatsApp numbers; login attempts are rate-limited by normalized email and IP.
- Cart state stored in browser `localStorage` under `tokoDapurUndaCart`, with entries shaped as `{ "slug": "...", "quantity": 1 }`.

### In progress

- No feature is explicitly marked as actively in progress in the inspected code. The storefront and cart are prototypes rather than a completed order-processing system.

### Not implemented

- Database-backed products, orders, order history, checkout, inventory reservation, and transaction persistence.
- Payment processing or server-side payment verification.
- Website push notifications or WhatsApp notification delivery.
- Persisted order statuses or staff/admin order management.

### Planned

- Complete the ordering workflow and enforce business rules server-side.
- Implement order lifecycle and payment workflows, then add the planned website push and WhatsApp notifications.

## Business rules and decisions

The following are project rules/decisions, not all of which are enforced by the current application:

- Bakery products are prepared before customer ordering; the current catalog is static and does not model production or stock operations.
- Orders are intended for customer pickup at the store.
- Customers must log in to place an order. The current cart itself remains accessible without login, and order submission does not yet exist.
- The project payment decision allows QRIS, BRI transfer, and cash; no payment workflow or backend integration is implemented.
- No VAT/PPN is charged. There is no checkout or tax calculation to enforce this yet.
- Planned order statuses: **Pesanan Masuk**, **Dikemas**, **Siap Diambil**, **Selesai**. These statuses are not currently stored or processed.
- Notifications are planned through website push and WhatsApp; neither delivery channel is implemented.

## Database and authentication

- `App\Models\User` is the only application model currently present; no product or order models/relations were found.
- Available migration files create:
  - `users` and the framework `password_reset_tokens` and `sessions` tables.
  - A nullable `whatsapp` column on `users`.
  - Framework cache, queue jobs, job batches, and failed jobs tables.
- These are migration files in the repository; this document does not assert that they have been run on any particular database.
- The current runtime configuration reports MySQL as the default connection and database-backed sessions. `.env.example` uses SQLite as its example connection; actual environments are controlled by their environment configuration.
- Authentication uses Laravel's `web` guard and Eloquent `User`. Passwords are hashed; logout invalidates the session and regenerates the CSRF token. Laravel web forms use CSRF protection.
- Registration and login validation live in `app/Http/Requests/`; login throttling is implemented in `app/Http/Middleware/ThrottleCustomerLogin.php` and `app/Support/CustomerLoginRateLimiter.php`.
- The cart is client-side only. Browser-supplied prices, stock, and quantities must not be trusted when implementing order persistence or payment.

## Technical notes

- Reuse the shared customer layout and components rather than creating page-specific copies.
- Product data is currently defined in `app/Support/ProductCatalog.php`; update its consumers consistently if catalog behavior changes.
- Cart persistence and UI behavior are in `public/js/customer-cart.js`; customer product behavior is in `public/js/customer-product.js`.
- The Vite configuration uses `resources/css/app.css` and `resources/js/app.js`; customer pages also load their existing public CSS/JS assets directly.
- Feature tests are in `tests/Feature/` and cover cart, product detail, customer authentication, and registration. Run the focused tests relevant to a change.
- Before implementing checkout, confirm authentication requirements and validate catalog prices/stock on the server; do not treat localStorage contents as authoritative.
