<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\MidtransService;
use Database\Seeders\ProductDetailSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use ReflectionMethod;
use Tests\TestCase;

class BugAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_and_all_43_product_detail_pages_respond_200_without_image_files(): void
    {
        Storage::fake('public');

        $seeder = new ProductDetailSeeder;
        $method = new ReflectionMethod(ProductDetailSeeder::class, 'productDetails');
        /** @var array<string, array<string, mixed>> $detailsMap */
        $detailsMap = $method->invoke($seeder);

        $this->assertCount(43, $detailsMap);

        $index = 0;
        foreach (array_keys($detailsMap) as $slug) {
            $name = Str::of($slug)->replace('-', ' ')->title()->toString();

            Product::query()->create([
                'name' => $name,
                'slug' => $slug,
                'price' => 15000 + ($index * 500),
                'stock' => ($index % 10) + 1,
                // Alternate between null and non-existent storage paths to ensure missing files never 500.
                'image' => $index % 2 === 0 ? null : "products/missing-{$slug}.jpg",
                'category' => 'Roti Audit',
            ]);

            $index++;
        }

        $seeder->run();

        $this->assertSame(43, Product::query()->count());

        $this->get(route('home'))->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
        $this->get(route('password.request'))->assertOk();

        foreach (Product::query()->get() as $product) {
            $this->get(route('products.show', ['slug' => $product->slug]))
                ->assertOk()
                ->assertSee($product->name);
        }
    }

    public function test_nonexistent_product_slug_returns_clean_404(): void
    {
        $this->get('/produk/produk-tidak-ada-audit-99999')
            ->assertNotFound();
    }

    public function test_guest_and_customer_are_blocked_from_all_admin_routes(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::query()->create([
            'name' => 'Roti Audit Admin',
            'slug' => 'roti-audit-admin',
            'price' => 12000,
            'stock' => 5,
            'category' => 'Roti Manis',
        ]);
        $order = Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '+6281234567890',
            'pickup_date' => now('Asia/Jakarta')->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'total_amount' => 12000,
        ]);

        $requests = [
            ['GET', route('admin.dashboard')],
            ['GET', route('admin.products.index')],
            ['GET', route('admin.products.create')],
            ['POST', route('admin.products.store'), ['name' => 'Test', 'price' => 1000, 'stock' => 1, 'category' => 'Roti']],
            ['GET', route('admin.products.edit', $product)],
            ['PUT', route('admin.products.update', $product), ['name' => 'Test', 'price' => 1000, 'stock' => 1, 'category' => 'Roti']],
            ['DELETE', route('admin.products.destroy', $product)],
            ['GET', route('admin.orders.index')],
            ['GET', route('admin.orders.show', $order)],
            ['PATCH', route('admin.orders.update', $order), ['order_status' => Order::STATUS_CANCELLED]],
            ['POST', route('admin.orders.cash-payment', $order)],
            ['GET', route('admin.customers.index')],
            ['GET', route('admin.reports.index')],
            ['GET', route('admin.reports.export.pdf')],
            ['GET', route('admin.reports.export.excel')],
            ['GET', route('admin.reports.export.csv')],
        ];

        // Guest must be redirected to login.
        foreach ($requests as $entry) {
            [$method, $url] = $entry;
            $payload = $entry[2] ?? [];
            $this->call($method, $url, $payload)->assertRedirect(route('login'));
        }

        // Customer must receive 403 Forbidden.
        $this->actingAs($customer);
        foreach ($requests as $entry) {
            [$method, $url] = $entry;
            $payload = $entry[2] ?? [];
            $this->call($method, $url, $payload)->assertForbidden();
        }
    }

    public function test_customer_cannot_view_print_receipt_or_cancel_another_customers_order(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $product = Product::query()->create([
            'name' => 'Roti Privasi',
            'slug' => 'roti-privasi',
            'price' => 18000,
            'stock' => 10,
            'category' => 'Roti Manis',
        ]);

        $orderB = Order::query()->create([
            'user_id' => $customerB->id,
            'customer_name' => $customerB->name,
            'customer_whatsapp' => '+6281234567891',
            'pickup_date' => now('Asia/Jakarta')->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 18000,
            'qris_url' => 'https://example.test/qr.png',
        ]);

        OrderItem::query()->create([
            'order_id' => $orderB->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 18000,
            'quantity' => 1,
            'subtotal' => 18000,
        ]);

        $this->actingAs($customerA);

        $this->get(route('orders.show', $orderB))->assertNotFound();
        $this->get(route('orders.receipt', $orderB))->assertForbidden();
        $this->get(route('customer.orders.qris', $orderB))->assertForbidden();
        $this->get(route('customer.orders.va', $orderB))->assertForbidden();
        $this->get(route('customer.orders.payment-status', $orderB))->assertForbidden();
        $this->get(route('customer.orders.status-realtime', $orderB))->assertForbidden();
        $this->get(route('orders.download-qr', $orderB))->assertNotFound();
        $this->put(route('orders.reviews.store', $orderB), [
            'rating' => 5,
            'body' => 'Tidak seharusnya bisa mengulas.',
        ])->assertNotFound();
        $this->get(route('checkout.show', ['order' => $orderB->id]))->assertNotFound();

        $this->patch(route('admin.orders.update', $orderB), [
            'order_status' => Order::STATUS_CANCELLED,
        ])->assertForbidden();

        $this->assertSame(Order::STATUS_COMPLETED, $orderB->fresh()->order_status);
    }

    public function test_cart_rejects_zero_or_negative_quantity_and_caps_quantity_exceeding_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::query()->create([
            'name' => 'Roti Batas Stok',
            'slug' => 'roti-batas-stok',
            'price' => 15000,
            'stock' => 3,
            'category' => 'Roti Manis',
        ]);

        $this->actingAs($customer);

        $this->postJson(route('cart.add'), [
            'slug' => $product->slug,
            'quantity' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors(['quantity']);

        $this->postJson(route('cart.add'), [
            'slug' => $product->slug,
            'quantity' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseCount('carts', 0);

        $this->postJson(route('cart.add'), [
            'slug' => $product->slug,
            'quantity' => 10,
        ])->assertOk();

        $this->assertDatabaseHas('carts', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $this->postJson(route('cart.add'), [
            'slug' => $product->slug,
            'quantity' => 1,
        ])->assertUnprocessable();

        $this->patchJson(route('cart.update'), [
            'slug' => $product->slug,
            'quantity' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors(['quantity']);

        $this->patchJson(route('cart.update'), [
            'slug' => $product->slug,
            'quantity' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['quantity']);

        $this->patchJson(route('cart.update'), [
            'slug' => $product->slug,
            'quantity' => 99,
        ])->assertOk()->assertJsonPath('capped', true);

        $this->assertDatabaseHas('carts', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
    }

    public function test_checkout_with_empty_cart_is_handled_safely_without_500(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer);

        $this->get(route('checkout.show'))->assertOk();

        $this->withHeaders([
            'Idempotency-Key' => (string) Str::uuid(),
        ])->postJson(route('checkout.store'), [
            'name' => $customer->name,
            'whatsapp' => '081234567890',
            'payment_method' => 'cash',
        ])->assertUnprocessable()->assertJsonValidationErrors(['items']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_handles_product_stock_becoming_zero_just_before_submission(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::query()->create([
            'name' => 'Roti Race Condition',
            'slug' => 'roti-race-condition',
            'price' => 20000,
            'stock' => 2,
            'category' => 'Roti Manis',
        ]);

        Cart::query()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        // Simulate stock dropping to 0 right before checkout submission.
        $product->update(['stock' => 0]);

        $this->actingAs($customer);

        // Explicit items payload (stale client state)
        $responseWithItems = $this->withHeaders([
            'Idempotency-Key' => (string) Str::uuid(),
        ])->postJson(route('checkout.store'), [
            'name' => $customer->name,
            'whatsapp' => '081234567890',
            'payment_method' => 'cash',
            'items' => [
                ['slug' => $product->slug, 'quantity' => 2],
            ],
        ]);

        $responseWithItems
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.quantity']);

        $this->assertStringContainsString(
            'tidak mencukupi',
            (string) $responseWithItems->json('errors')['items.0.quantity'][0],
        );

        // Cart-backed submission without explicit items
        $this->withHeaders([
            'Idempotency-Key' => (string) Str::uuid(),
        ])->postJson(route('checkout.store'), [
            'name' => $customer->name,
            'whatsapp' => '081234567890',
            'payment_method' => 'cash',
        ])->assertUnprocessable()->assertJsonValidationErrors(['items']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_admin_reports_and_exports_succeed_with_zero_transactions(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $emptyFilter = [
            'period' => 'custom',
            'start_date' => '2020-01-01',
            'end_date' => '2020-01-02',
        ];

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.reports.index', $emptyFilter))->assertOk();

        $this->get(route('admin.reports.index', array_merge($emptyFilter, ['partial' => 1])))
            ->assertOk()
            ->assertJsonStructure(['summaryHtml', 'tableHtml']);

        $pdfResponse = $this->get(route('admin.reports.export.pdf', $emptyFilter));
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

        $excelResponse = $this->get(route('admin.reports.export.excel', $emptyFilter));
        $excelResponse->assertOk();
        $this->assertStringStartsWith('PK', $excelResponse->streamedContent());

        $csvResponse = $this->get(route('admin.reports.export.csv', $emptyFilter));
        $csvResponse->assertOk();
        $this->assertNotEmpty($csvResponse->streamedContent());
    }

    public function test_admin_reports_exports_and_customer_receipt_pdf_succeed_with_transactions(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::query()->create([
            'name' => 'Roti Laporan',
            'slug' => 'roti-laporan',
            'price' => 25000,
            'stock' => 20,
            'category' => 'Roti Manis',
        ]);

        $paidOrder = Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '+6281234567892',
            'pickup_date' => now('Asia/Jakarta')->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 50000,
        ]);

        OrderItem::query()->create([
            'order_id' => $paidOrder->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 25000,
            'quantity' => 2,
            'subtotal' => 50000,
        ]);

        $cashOrder = Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '+6281234567892',
            'pickup_date' => now('Asia/Jakarta')->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 25000,
        ]);

        OrderItem::query()->create([
            'order_id' => $cashOrder->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 25000,
            'quantity' => 1,
            'subtotal' => 25000,
        ]);

        Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '+6281234567892',
            'pickup_date' => now('Asia/Jakarta')->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'bri_va',
            'order_status' => Order::STATUS_CANCELLED,
            'payment_status' => Order::PAYMENT_STATUS_FAILED,
            'total_amount' => 25000,
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.reports.index', ['period' => 'all']))->assertOk();

        $pdfResponse = $this->get(route('admin.reports.export.pdf', ['period' => 'all']));
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

        $excelResponse = $this->get(route('admin.reports.export.excel', ['period' => 'all']));
        $excelResponse->assertOk();
        $this->assertStringStartsWith('PK', $excelResponse->streamedContent());

        $csvResponse = $this->get(route('admin.reports.export.csv', ['period' => 'all']));
        $csvResponse->assertOk();
        $this->assertNotEmpty($csvResponse->streamedContent());

        $this->actingAs($customer);
        $receiptResponse = $this->get(route('orders.receipt', $paidOrder));
        $receiptResponse->assertOk();
        $this->assertStringStartsWith('%PDF', $receiptResponse->getContent());
    }

    public function test_checkout_prevents_price_tampering_from_client_payload(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::query()->create([
            'name' => 'Roti Anti Tamper',
            'slug' => 'roti-anti-tamper',
            'price' => 15000,
            'stock' => 10,
            'category' => 'Roti Manis',
        ]);

        Cart::query()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($customer);

        // Sending extra price/subtotal keys inside items must be rejected by strict array validation.
        $this->withHeaders([
            'Idempotency-Key' => (string) Str::uuid(),
        ])->postJson(route('checkout.store'), [
            'name' => $customer->name,
            'whatsapp' => '081234567890',
            'payment_method' => 'cash',
            'items' => [
                [
                    'slug' => $product->slug,
                    'quantity' => 2,
                    'price' => 100,
                    'subtotal' => 200,
                ],
            ],
        ])->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);

        // Sending top-level tampered price fields must be ignored; server computes total from products table.
        $response = $this->withHeaders([
            'Idempotency-Key' => (string) Str::uuid(),
        ])->postJson(route('checkout.store'), [
            'name' => $customer->name,
            'whatsapp' => '081234567890',
            'payment_method' => 'cash',
            'price' => 100,
            'subtotal' => 100,
            'total_amount' => 100,
            'unit_price' => 100,
        ]);

        $response->assertCreated()->assertJsonPath('total_amount', 30000);

        $order = Order::query()->firstOrFail();
        $this->assertSame(30000, (int) $order->total_amount);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'unit_price' => 15000,
            'quantity' => 2,
            'subtotal' => 30000,
        ]);
    }

    public function test_midtrans_webhook_rejects_invalid_signature_and_payment_status_prevents_spoofing(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-audit-secret-key']);

        $owner = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        $order = Order::query()->create([
            'user_id' => $owner->id,
            'customer_name' => $owner->name,
            'customer_whatsapp' => '+6281234567893',
            'pickup_date' => now('Asia/Jakarta')->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'total_amount' => 30000,
        ]);

        $order->midtrans_order_id = 'DUNDA-'.$order->id;
        $order->save();

        // Invalid 128-char signature must be rejected with 403 and leave order unpaid.
        $this->postJson(route('midtrans.notification'), [
            'order_id' => $order->midtrans_order_id,
            'transaction_id' => 'trx-fake-1',
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'payment_type' => 'qris',
            'signature_key' => str_repeat('a', 128),
        ])->assertForbidden();

        $this->assertSame(Order::PAYMENT_STATUS_PENDING, $order->fresh()->payment_status);

        // Malformed signature length must be rejected with 422.
        $this->postJson(route('midtrans.notification'), [
            'order_id' => $order->midtrans_order_id,
            'transaction_id' => 'trx-fake-2',
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'payment_type' => 'qris',
            'signature_key' => 'short-fake-signature',
        ])->assertUnprocessable();

        $this->assertSame(Order::PAYMENT_STATUS_PENDING, $order->fresh()->payment_status);

        // Guest and other customers cannot access payment-status endpoint.
        $this->getJson(route('customer.orders.payment-status', $order))->assertUnauthorized();

        $this->actingAs($otherCustomer)
            ->getJson(route('customer.orders.payment-status', $order))
            ->assertForbidden();

        // Owner cannot spoof paid status via query params, nor when Midtrans response fails integrity checks.
        $this->mock(MidtransService::class, function (MockInterface $mock) use ($order): void {
            $mock->shouldReceive('getTransactionStatus')
                ->once()
                ->with($order->midtrans_order_id)
                ->andReturn([
                    'status_code' => '201',
                    'order_id' => $order->midtrans_order_id,
                    'transaction_status' => 'pending',
                ]);

            $mock->shouldReceive('getTransactionStatus')
                ->once()
                ->with($order->midtrans_order_id)
                ->andReturn([
                    'status_code' => '400',
                    'order_id' => 'DUNDA-999999',
                    'transaction_status' => 'settlement',
                ]);
        });

        $this->actingAs($owner)
            ->getJson(route('customer.orders.payment-status', $order).'?payment_status=paid&transaction_status=settlement&is_paid=1')
            ->assertOk()
            ->assertJsonPath('is_paid', false)
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_PENDING);

        $this->assertSame(Order::PAYMENT_STATUS_PENDING, $order->fresh()->payment_status);

        $this->actingAs($owner)
            ->getJson(route('customer.orders.payment-status', $order))
            ->assertOk()
            ->assertJsonPath('is_paid', false)
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_PENDING);

        $freshOrder = $order->fresh();
        $this->assertSame(Order::PAYMENT_STATUS_PENDING, $freshOrder->payment_status);
        $this->assertSame(Order::STATUS_AWAITING_PAYMENT, $freshOrder->order_status);
    }

    public function test_product_and_avatar_uploads_reject_non_image_or_spoofed_files(): void
    {
        Storage::fake('public');

        $admin = $this->createAdmin();
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($admin);

        $baseProductPayload = [
            'name' => 'Roti Audit Upload',
            'price' => 15000,
            'stock' => 10,
            'category' => 'Roti Manis',
        ];

        // PHP file upload must be rejected.
        $this->postJson(route('admin.products.store'), array_merge($baseProductPayload, [
            'image' => UploadedFile::fake()->create('shell.php', 50, 'application/x-php'),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['image']);

        // Spoofed .jpg containing PHP code must be rejected.
        $this->postJson(route('admin.products.store'), array_merge($baseProductPayload, [
            'image' => UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo "shell"; ?>'),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['image']);

        // Oversized (> 2048 KB) image must be rejected.
        $this->postJson(route('admin.products.store'), array_merge($baseProductPayload, [
            'image' => UploadedFile::fake()->create('oversize.jpg', 3000, 'image/jpeg'),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['image']);

        // Valid image upload succeeds and stores file.
        $this->post(route('admin.products.store'), array_merge($baseProductPayload, [
            'image' => UploadedFile::fake()->image('roti-valid.jpg', 300, 300),
        ]))->assertRedirect(route('admin.products.index'));

        $created = Product::query()->where('name', 'Roti Audit Upload')->firstOrFail();
        $this->assertNotNull($created->image);
        Storage::disk('public')->assertExists($created->image);

        // Updating product with PHP file must be rejected.
        $this->putJson(route('admin.products.update', $created), array_merge($baseProductPayload, [
            'image' => UploadedFile::fake()->create('shell.php', 50, 'application/x-php'),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['image']);

        // Customer avatar upload rejects PHP and spoofed files.
        $this->actingAs($customer);

        $this->patchJson(route('customer.profile.avatar'), [
            'avatar' => UploadedFile::fake()->create('shell.php', 50, 'application/x-php'),
        ])->assertUnprocessable()->assertJsonValidationErrors(['avatar']);

        $this->patchJson(route('customer.profile.avatar'), [
            'avatar' => UploadedFile::fake()->createWithContent('fake.jpg', 'not an image'),
        ])->assertUnprocessable()->assertJsonValidationErrors(['avatar']);
    }

    public function test_registration_and_profile_update_prevent_admin_role_mass_assignment(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Pelanggan Audit',
            'email' => 'audit-mass-assign@example.com',
            'whatsapp' => '081234567890',
            'password' => 'KuatBanget123!@#',
            'password_confirmation' => 'KuatBanget123!@#',
            'role' => 'admin',
            'is_admin' => 1,
        ])->assertRedirect(route('login'));

        $user = User::query()->where('email', 'audit-mass-assign@example.com')->firstOrFail();
        $this->assertSame('customer', $user->role);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($user)->put(route('customer.profile.update'), [
            'name' => 'Updated Customer',
            'email' => $user->email,
            'whatsapp' => '081234567890',
            'role' => 'admin',
            'is_admin' => 1,
            'is_active' => false,
        ])->assertRedirect(route('customer.profile.edit'));

        $freshUser = $user->fresh();
        $this->assertSame('customer', $freshUser->role);
        $this->assertTrue($freshUser->is_active);
    }

    public function test_login_rate_limiting_blocks_brute_force_attempts(): void
    {
        $customer = User::factory()->create([
            'email' => 'bruteforce-audit@example.com',
            'password' => 'KuatBanget123!@#',
            'role' => 'customer',
            'is_active' => true,
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => $customer->email,
                'password' => 'SalahPassword123!',
            ])->assertRedirect()->assertSessionHasErrors('email');
        }

        $throttledResponse = $this->post(route('login.store'), [
            'email' => $customer->email,
            'password' => 'SalahPassword123!',
        ]);

        $throttledResponse->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            (string) session('errors')->first('email'),
        );

        $this->postJson(route('login.store'), [
            'email' => $customer->email,
            'password' => 'SalahPassword123!',
        ])->assertTooManyRequests();
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }
}
