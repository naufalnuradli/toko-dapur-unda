<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\XenditService;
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

        $this->mock(XenditService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('createInvoice');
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

    public function test_online_checkout_persists_invoice_url_and_fifteen_minute_expiry(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();
        $this->travelTo('2026-11-08 07:00:00 Asia/Jakarta');

        $this->mock(XenditService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createInvoice')
                ->once()
                ->andReturn('https://checkout.xendit.co/web/test-invoice');
        });

        $response = $this->actingAs($customer)
            ->postJson(
                route('checkout.store'),
                $this->checkoutPayload($product, 'qris'),
                ['Idempotency-Key' => 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b'],
            );

        $response->assertCreated()
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_PENDING)
            ->assertJsonPath('invoice_url', 'https://checkout.xendit.co/web/test-invoice');

        $order = Order::query()->firstOrFail();
        $this->assertSame('https://checkout.xendit.co/web/test-invoice', $order->xendit_invoice_url);
        $this->assertSame('2026-11-08 00:15:00', $order->payment_expires_at->utc()->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 2,
        ]);
    }

    public function test_online_checkout_redirects_to_the_xendit_invoice_for_browser_requests(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();

        $this->mock(XenditService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createInvoice')
                ->once()
                ->andReturn('https://checkout.xendit.co/web/test-invoice');
        });

        $this->actingAs($customer)
            ->post(
                route('checkout.store'),
                $this->checkoutPayload($product, 'qris'),
                ['Idempotency-Key' => 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b'],
            )
            ->assertRedirect('https://checkout.xendit.co/web/test-invoice');
    }

    public function test_repeated_online_checkout_reuses_the_existing_invoice_url(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();
        $checkoutKey = 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b';

        $this->mock(XenditService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createInvoice')
                ->once()
                ->andReturn('https://checkout.xendit.co/web/test-invoice');
        });

        $payload = $this->checkoutPayload($product, 'qris');
        $this->actingAs($customer)
            ->postJson(route('checkout.store'), $payload, ['Idempotency-Key' => $checkoutKey])
            ->assertCreated()
            ->assertJsonPath('invoice_url', 'https://checkout.xendit.co/web/test-invoice');

        $this->actingAs($customer)
            ->postJson(route('checkout.store'), $payload, ['Idempotency-Key' => $checkoutKey])
            ->assertOk()
            ->assertJsonPath('invoice_url', 'https://checkout.xendit.co/web/test-invoice');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 2,
        ]);
    }

    public function test_xendit_failure_cancels_order_and_restores_stock_for_retry(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();
        $checkoutKey = 'b1b8c2f0-8396-43f3-aad9-3a4d39fa8a8b';

        $this->mock(XenditService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createInvoice')
                ->once()
                ->andThrow(new RuntimeException('Xendit unavailable'));
        });

        $this->actingAs($customer)
            ->postJson(
                route('checkout.store'),
                $this->checkoutPayload($product, 'bri_va'),
                ['Idempotency-Key' => $checkoutKey],
            )
            ->assertStatus(502)
            ->assertJsonPath('message', 'Layanan pembayaran sedang tidak tersedia. Stok telah dilepas; silakan coba lagi.');

        $order = Order::query()->firstOrFail();
        $this->assertSame(Order::STATUS_CANCELLED, $order->order_status);
        $this->assertSame(Order::PAYMENT_STATUS_FAILED, $order->payment_status);
        $this->assertNull($order->checkout_idempotency_key);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 3,
        ]);
    }

    private function createProduct(): Product
    {
        return Product::query()->create([
            'name' => 'Roti Unda',
            'slug' => 'roti-unda',
            'price' => 15000,
            'stock' => 3,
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
