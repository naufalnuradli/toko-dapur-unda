<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class OrderControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_checkout_is_idempotent_and_reserves_stock_once(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();
        $checkoutKey = 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b';
        $payload = $this->checkoutPayload($product, 'cash');

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('createQrisCharge');
        });

        $this->actingAs($customer)
            ->postJson(route('checkout.store'), $payload, ['Idempotency-Key' => $checkoutKey])
            ->assertCreated()
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_UNPAID);

        $this->actingAs($customer)
            ->postJson(route('checkout.store'), $payload, ['Idempotency-Key' => $checkoutKey])
            ->assertOk();

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 2,
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'product_name' => 'Roti Unda',
            'unit_price' => 15000,
            'quantity' => 1,
            'subtotal' => 15000,
        ]);
    }

    public function test_online_checkout_persists_qris_data_and_fifteen_minute_expiry(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();
        $this->travelTo('2026-11-08 07:00:00 Asia/Jakarta');

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createQrisCharge')
                ->once()
                ->andReturn([
                    'transaction_id' => 'trx-qris-1',
                    'order_id' => 'DUNDA-1',
                    'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-qris-1/qr-code',
                    'qr_string' => '000201010212',
                    'expiry_time' => '2026-11-08 07:15:00',
                ]);
        });

        $response = $this->actingAs($customer)
            ->postJson(
                route('checkout.store'),
                $this->checkoutPayload($product, 'qris'),
                ['Idempotency-Key' => 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b'],
            );

        $order = Order::query()->firstOrFail();

        $response->assertCreated()
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_PENDING)
            ->assertJsonPath('redirect_url', route('customer.orders.qris', $order))
            ->assertJsonPath('qris_url', 'https://api.sandbox.midtrans.com/v2/qris/trx-qris-1/qr-code');

        $this->assertSame('https://api.sandbox.midtrans.com/v2/qris/trx-qris-1/qr-code', $order->qris_url);
        $this->assertSame('000201010212', $order->qr_string);
        $this->assertSame('2026-11-08 00:15:00', $order->payment_expires_at->utc()->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 2,
        ]);
    }

    public function test_online_checkout_redirects_to_qris_page_for_browser_requests(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createQrisCharge')
                ->once()
                ->andReturn([
                    'transaction_id' => 'trx-qris-2',
                    'order_id' => 'DUNDA-1',
                    'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-qris-2/qr-code',
                    'qr_string' => null,
                    'expiry_time' => null,
                ]);
        });

        $response = $this->actingAs($customer)
            ->post(
                route('checkout.store'),
                $this->checkoutPayload($product, 'qris'),
                ['Idempotency-Key' => 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b'],
            );

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('customer.orders.qris', $order));
    }

    public function test_repeated_online_checkout_reuses_the_existing_qris_url(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();
        $checkoutKey = 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b';

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createQrisCharge')
                ->once()
                ->andReturn([
                    'transaction_id' => 'trx-qris-3',
                    'order_id' => 'DUNDA-1',
                    'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-qris-3/qr-code',
                    'qr_string' => null,
                    'expiry_time' => null,
                ]);
        });

        $payload = $this->checkoutPayload($product, 'qris');
        $this->actingAs($customer)
            ->postJson(route('checkout.store'), $payload, ['Idempotency-Key' => $checkoutKey])
            ->assertCreated()
            ->assertJsonPath('qris_url', 'https://api.sandbox.midtrans.com/v2/qris/trx-qris-3/qr-code');

        $this->actingAs($customer)
            ->postJson(route('checkout.store'), $payload, ['Idempotency-Key' => $checkoutKey])
            ->assertOk()
            ->assertJsonPath('qris_url', 'https://api.sandbox.midtrans.com/v2/qris/trx-qris-3/qr-code');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 2,
        ]);
    }

    public function test_new_checkout_with_a_fresh_key_is_allowed_after_a_terminal_order(): void
    {
        $customer = User::factory()->create();
        $terminalStatuses = [
            [Order::STATUS_CANCELLED, Order::PAYMENT_STATUS_PENDING],
            [Order::STATUS_AWAITING_PAYMENT, Order::PAYMENT_STATUS_EXPIRED],
            [Order::STATUS_AWAITING_PAYMENT, Order::PAYMENT_STATUS_FAILED],
        ];

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('createQrisCharge');
        });

        foreach ($terminalStatuses as $index => [$orderStatus, $paymentStatus]) {
            $customer = User::factory()->create();
            $oldKey = sprintf('00000000-0000-4000-8000-%012d', $index + 1);
            $newKey = sprintf('00000000-0000-4000-8000-%012d', $index + 10);
            $product = $this->createProduct('roti-unda-'.$index);
            $this->createPriorOrder($customer, $oldKey, $orderStatus, $paymentStatus);

            $this->actingAs($customer)
                ->postJson(
                    route('checkout.store'),
                    $this->checkoutPayload($product, 'cash'),
                    ['Idempotency-Key' => $oldKey],
                )
                ->assertStatus(409);

            $this->actingAs($customer)
                ->postJson(
                    route('checkout.store'),
                    $this->checkoutPayload($product, 'cash'),
                    ['Idempotency-Key' => $newKey],
                )
                ->assertCreated();

            $this->assertDatabaseHas('orders', [
                'checkout_idempotency_key' => $oldKey,
                'order_status' => $orderStatus,
                'payment_status' => $paymentStatus,
            ]);
            $this->assertDatabaseHas('orders', [
                'checkout_idempotency_key' => $newKey,
                'user_id' => $customer->id,
            ]);
            $this->assertDatabaseHas('products', [
                'id' => $product->id,
                'stock' => 2,
            ]);
        }

        $this->assertDatabaseCount('orders', 6);
    }

    public function test_checkout_rejects_missing_or_invalid_idempotency_keys(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();
        $payload = $this->checkoutPayload($product, 'cash');

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('createQrisCharge');
        });

        $this->actingAs($customer)
            ->postJson(route('checkout.store'), $payload)
            ->assertStatus(422)
            ->assertJsonPath('errors.idempotency_key.0', 'Kunci permintaan checkout wajib disertakan.');

        $this->actingAs($customer)
            ->postJson(route('checkout.store'), $payload, ['Idempotency-Key' => 'stale-checkout-key'])
            ->assertStatus(422)
            ->assertJsonPath(
                'errors.idempotency_key.0',
                'Kunci permintaan checkout tidak valid. Muat ulang halaman dan coba kembali.',
            );

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 3,
        ]);
    }

    public function test_another_customer_cannot_reuse_an_existing_idempotency_key(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $product = $this->createProduct();
        $checkoutKey = 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b';

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('createQrisCharge');
        });

        $this->actingAs($customer)
            ->postJson(
                route('checkout.store'),
                $this->checkoutPayload($product, 'cash'),
                ['Idempotency-Key' => $checkoutKey],
            )
            ->assertCreated();

        $this->actingAs($otherCustomer)
            ->postJson(
                route('checkout.store'),
                $this->checkoutPayload($product, 'cash'),
                ['Idempotency-Key' => $checkoutKey],
            )
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kunci permintaan checkout tidak valid.');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 2,
        ]);
    }

    public function test_midtrans_qris_failure_cancels_order_and_restores_stock_for_retry(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();
        $checkoutKey = 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b';

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createQrisCharge')
                ->once()
                ->andThrow(new RuntimeException('Midtrans unavailable'));
        });

        $this->actingAs($customer)
            ->postJson(
                route('checkout.store'),
                $this->checkoutPayload($product, 'qris'),
                ['Idempotency-Key' => $checkoutKey],
            )
            ->assertStatus(502)
            ->assertJsonPath('message', 'Layanan pembayaran QRIS sedang tidak tersedia. Stok telah dilepas; silakan coba lagi.');

        $order = Order::query()->firstOrFail();
        $this->assertSame(Order::STATUS_CANCELLED, $order->order_status);
        $this->assertSame(Order::PAYMENT_STATUS_FAILED, $order->payment_status);
        $this->assertNull($order->checkout_idempotency_key);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 3,
        ]);
    }

    public function test_online_checkout_persists_bri_va_data_and_fifteen_minute_expiry(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();
        $this->travelTo('2026-11-08 07:00:00 Asia/Jakarta');

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createBriVaCharge')
                ->once()
                ->andReturn([
                    'transaction_id' => 'trx-va-1',
                    'order_id' => 'DUNDA-1',
                    'va_number' => '8881000012345678',
                    'bank' => 'bri',
                    'expiry_time' => '2026-11-08 07:15:00',
                ]);
        });

        $response = $this->actingAs($customer)
            ->postJson(
                route('checkout.store'),
                $this->checkoutPayload($product, 'bri_va'),
                ['Idempotency-Key' => 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b'],
            );

        $order = Order::query()->firstOrFail();

        $response->assertCreated()
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_PENDING)
            ->assertJsonPath('redirect_url', route('customer.orders.va', $order))
            ->assertJsonPath('va_number', '8881000012345678')
            ->assertJsonPath('va_bank', 'bri');

        $this->assertSame('8881000012345678', $order->va_number);
        $this->assertSame('bri', $order->va_bank);
        $this->assertSame('2026-11-08 00:15:00', $order->payment_expires_at->utc()->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 2,
        ]);
    }

    public function test_online_checkout_redirects_to_va_page_for_browser_requests(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createBriVaCharge')
                ->once()
                ->andReturn([
                    'transaction_id' => 'trx-va-2',
                    'order_id' => 'DUNDA-1',
                    'va_number' => '8881000012345679',
                    'bank' => 'bri',
                    'expiry_time' => null,
                ]);
        });

        $response = $this->actingAs($customer)
            ->post(
                route('checkout.store'),
                $this->checkoutPayload($product, 'bri_va'),
                ['Idempotency-Key' => 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b'],
            );

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('customer.orders.va', $order));
    }

    public function test_repeated_bri_va_checkout_reuses_the_existing_va_number(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();
        $checkoutKey = 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b';

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createBriVaCharge')
                ->once()
                ->andReturn([
                    'transaction_id' => 'trx-va-3',
                    'order_id' => 'DUNDA-1',
                    'va_number' => '8881000012345680',
                    'bank' => 'bri',
                    'expiry_time' => null,
                ]);
        });

        $payload = $this->checkoutPayload($product, 'bri_va');
        $this->actingAs($customer)
            ->postJson(route('checkout.store'), $payload, ['Idempotency-Key' => $checkoutKey])
            ->assertCreated()
            ->assertJsonPath('va_number', '8881000012345680');

        $this->actingAs($customer)
            ->postJson(route('checkout.store'), $payload, ['Idempotency-Key' => $checkoutKey])
            ->assertOk()
            ->assertJsonPath('va_number', '8881000012345680');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 2,
        ]);
    }

    public function test_midtrans_bri_va_failure_cancels_order_and_restores_stock_for_retry(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();
        $checkoutKey = 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b';

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createBriVaCharge')
                ->once()
                ->andThrow(new RuntimeException('Midtrans unavailable'));
        });

        $this->actingAs($customer)
            ->postJson(
                route('checkout.store'),
                $this->checkoutPayload($product, 'bri_va'),
                ['Idempotency-Key' => $checkoutKey],
            )
            ->assertStatus(502)
            ->assertJsonPath('message', 'Layanan pembayaran BRI Virtual Account sedang tidak tersedia. Stok telah dilepas; silakan coba lagi.');

        $order = Order::query()->firstOrFail();
        $this->assertSame(Order::STATUS_CANCELLED, $order->order_status);
        $this->assertSame(Order::PAYMENT_STATUS_FAILED, $order->payment_status);
        $this->assertNull($order->checkout_idempotency_key);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 3,
        ]);
    }

    private function createProduct(string $slug = 'roti-unda'): Product
    {
        return Product::query()->create([
            'name' => 'Roti Unda',
            'slug' => $slug,
            'price' => 15000,
            'stock' => 3,
        ]);
    }

    private function createPriorOrder(
        User $customer,
        string $idempotencyKey,
        string $orderStatus,
        string $paymentStatus,
    ): Order {
        return Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => 'Pelanggan Unda',
            'customer_whatsapp' => '+6281234567890',
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => $orderStatus,
            'payment_status' => $paymentStatus,
            'total_amount' => 15000,
            'checkout_idempotency_key' => $idempotencyKey,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(Product $product, string $paymentMethod): array
    {
        return [
            'name' => 'Pelanggan Unda',
            'whatsapp' => '081234567890',
            'payment_method' => $paymentMethod,
            'items' => [
                ['slug' => $product->slug, 'quantity' => 1],
            ],
        ];
    }
}
