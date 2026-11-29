# Project Context

## Project

Toko Dapur Unda is a Laravel-rendered bakery storefront with a browser-side cart and a database-backed checkout/order foundation.

- Runtime observed: PHP 8.5.10; `composer.json` requires PHP `^8.3`.
- Installed framework: Laravel 13.39.0.
- Frontend: Blade, HTML, project CSS/JavaScript, Vite, and Tailwind CSS 4 dependencies. Customer pages primarily use hand-written styles in `public/css`, not Tailwind utility classes.
- Current top-level areas: `app/` (application code), `routes/`, `resources/views/` (Blade), `public/css/` and `public/js/` (customer assets), `database/migrations/`, `tests/`, and `resources/css/` / `resources/js/` (Vite entry points).

## Architecture and routes

- Server-rendered Laravel application; customer routes are in `routes/web.php`, and legacy payment callbacks are in `routes/api.php`.
- `resources/views/layouts/customer.blade.php` is the shared customer layout, with reusable header and footer components under `resources/views/components/customer/`.
- The customer pages are `resources/views/customer/home.blade.php`, `products/show.blade.php`, `cart/index.blade.php`, `auth/login.blade.php`, and `auth/register.blade.php`.
- `App\Models\Product` provides the database-backed catalog. `CustomerAuthController` handles customer registration, login, and logout.
- Customer-specific styles and scripts are under `public/css/` and `public/js/`; the shared/home script also implements responsive navigation behavior.
- Route surface includes `/`, `/produk/{slug}`, `/keranjang`, authenticated GET/POST `/checkout`, `/login`, `/register`, authenticated `POST /logout`, and admin product/order routes under `/admin` protected by `auth` and `admin`.

## Feature status

### Implemented

- Customer storefront pages load product records from the database.
- Catalog search/filter interactions and responsive shared customer navigation.
- The homepage includes value propositions, category cards linked to catalog filters, the product catalog, sample testimonial placeholders, and native FAQ accordions. Signed-in customers see their latest unexpired pending Xendit order with a link to resume payment; review cards are placeholders until verified reviews are available.
- Product quantity controls and a cart UI with quantity, stock, subtotal, and total display.
- Customer registration, login, and logout using Laravel's web/session authentication. Registration validates and normalizes email and Indonesian WhatsApp numbers; login attempts are rate-limited by normalized email and IP.
- Cart state stored in browser `localStorage` under `tokoDapurUndaCart`, with entries shaped as `{ "slug": "...", "quantity": 1 }`.
- Admin product and stock management, plus the incoming-order queue, order details, validated status transitions, cash-payment confirmation, and transactional stock restoration on cancellation.
- Admin operational dashboard with today's paid-order sales summary, payment-method counts, order pipeline, ready-for-pickup count, recent orders awaiting processing, and low-stock alerts.
- Xendit Invoice checkout for online payments with a 15-minute invoice expiry, checkout idempotency, and transactional stock release when invoice creation fails.
- Legacy Midtrans notification handling remains available for existing Midtrans orders; Xendit payment notifications are not yet implemented.

### Not implemented

- Website push notifications or WhatsApp notification delivery.

### Planned

- Add the planned website push and WhatsApp notifications.

## Business rules and decisions

The following are project rules/decisions, not all of which are enforced by the current application:

- Bakery products are prepared before customer ordering; products and stock are represented in the database.
- Orders are intended for customer pickup at the store.
- Customers must log in to place an order. The cart itself remains accessible without login.
- The project payment decision allows QRIS, BRI Virtual Account, and cash. New online checkout uses Xendit Invoice; cash collection can be confirmed by an admin at pickup.
- No VAT/PPN is charged.
- Order and payment statuses are stored separately. Admin order transitions and cash-payment confirmation are implemented; legacy Midtrans notifications update online payment status independently of order processing status.
- Notifications are planned through website push and WhatsApp; neither delivery channel is implemented.

## Database and authentication

- Application models include `User`, `Product`, `Order`, and `OrderItem`.
- Available migration files create:
  - `users` and the framework `password_reset_tokens` and `sessions` tables.
  - A nullable `whatsapp` column on `users`.
  - A `role` column on `users`, defaulting to `customer`.
  - `products` with integer-rupiah prices, unsigned stock, nullable `image`, and `category` defaulting to `Lainnya`.
  - `orders` and `order_items` for persisted order snapshots.
  - Nullable `order_items.product_id` references for safely restoring stock for orders created after the relationship migration.
  - Nullable Midtrans references, Snap token, payment expiry, and checkout idempotency key on `orders`.
  - Nullable Xendit invoice URL on `orders` for retry-safe checkout redirects.
  - Framework cache, queue jobs, job batches, and failed jobs tables.
- These are migration files in the repository; this document does not assert that they have been run on any particular database.
- The current runtime configuration reports MySQL as the default connection and database-backed sessions. `.env.example` uses SQLite as its example connection; actual environments are controlled by their environment configuration.
- Authentication uses Laravel's `web` guard and Eloquent `User`. Passwords are hashed; logout invalidates the session and regenerates the CSRF token. Laravel web forms use CSRF protection.
- Registration and login validation live in `app/Http/Requests/`; login throttling is implemented in `app/Http/Middleware/ThrottleCustomerLogin.php` and `app/Support/CustomerLoginRateLimiter.php`.
- The cart is client-side only. Browser-supplied prices, stock, and quantities are not trusted during order creation.

## Technical notes

- Reuse the shared customer layout and components rather than creating page-specific copies.
- Customer catalog queries use `App\Models\Product`; descriptions and other product facts not represented in the current schema remain unavailable.
- Cart persistence and UI behavior are in `public/js/customer-cart.js`; customer product behavior is in `public/js/customer-product.js`.
- The Vite configuration uses `resources/css/app.css` and `resources/js/app.js`; customer pages also load their existing public CSS/JS assets directly.
- Feature tests are in `tests/Feature/` and cover cart, product detail, customer authentication, registration, and admin product/order management.
- The checkout controller reloads prices and stock from the database and locks product rows during order creation; do not treat localStorage contents as authoritative.
- Admin endpoints must use both `auth` and the registered `admin` middleware alias. The `role` attribute is not mass assignable, so customer registration cannot set its own role.
- Product administration updates the same `products` database rows read by the customer catalog. Product image files are stored on Laravel's `public` disk under `products/`; serving them requires the public storage link in the deployment environment.
- Admin order cancellation locks the order and products and restores stock transactionally. Existing order items without `product_id` are deliberately not auto-restocked or cancellable until reconciled because the immutable product-name snapshot cannot safely identify a product after product renames.
- The `order_items.product_id` relationship migration is required before using the updated checkout and admin cancellation flow; migration execution is an environment/deployment step and has not been performed as part of this work.
- Xendit invoice credentials are read from `XENDIT_SECRET_KEY` through `config/services.php`; requests use the Laravel HTTP client with Basic Auth.
- The `/api/midtrans/notification` endpoint remains for legacy Midtrans orders and verifies the Midtrans SHA-512 signature, expected amount, order reference, and payment method before applying an idempotent, locked status transition.
- Xendit success and failure redirects return to the authenticated order status page; payment status still requires a server-verified Xendit notification, which is not yet implemented.
- The new Midtrans order-metadata migration has not been run. Failed/expired stock release currently depends on Midtrans delivering its signed notification; no local scheduled expiry-reconciliation job is configured.
- Dashboard sales and payment-method figures use orders created on the current Jakarta date that are currently marked paid. The schema does not record a payment timestamp, so they do not represent the exact time funds were received.
### Xendit Webhook & Callback Specifications
- **Endpoint Route:** `POST /api/xendit/callback` registered in `routes/api.php` (exempt from CSRF).
- **Security Verification:** Incoming webhooks must verify the `x-callback-token` request header against `config('services.xendit.callback_token')` (environment variable `XENDIT_CALLBACK_TOKEN`).
- **Idempotency & Transactions:** 
  - Payment callback processing must use `DB::transaction()` and row locking (`lockForUpdate()`) on the `Order` record.
  - `PAID` payload status transitions order status to `paid` idempotently (ignores update if already paid).
  - `EXPIRED` or `FAILED` payload status transitions order status to `failed`/`cancelled` and safely restores product stock within the transaction, matching the admin cancellation logic.
  ## Immediate Next Task: Xendit Webhook Implementation
- **Callback Route:** `POST /api/xendit/callback` defined in `routes/api.php` (exempt from CSRF).
- **Security:** Must validate incoming header `x-callback-token` against `config('services.xendit.callback_token')` (`XENDIT_CALLBACK_TOKEN`).
- **Processing Logic:**
  - Wrap processing in `DB::transaction()` with `lockForUpdate()` on the `Order` record.
  - On `PAID`: Update order status to `paid` idempotently.
  - On `EXPIRED` / `FAILED`: Update status and restore product stock transactionally (mirroring the admin cancellation logic).