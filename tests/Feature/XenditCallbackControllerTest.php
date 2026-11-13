<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class XenditCallbackControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_paid_callback_marks_order_paid_and_advances_processing(): void
    {
        config()->set('services.xendit.callback_token', 'callback-secret');
        $order = $this->createOnlineOrder();

        $this->postJson(route('xendit.callback'), $this->callbackFor($order, 'PAID'), [
            'x-callback-token' => 'callback-secret',
        ])
            ->assertOk()
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_PAID)
            ->assertJsonPath('order_status', Order::STATUS_AWAITING_PROCESSING);
    }

    public function test_duplicate_expired_callback_restores_stock_only_once(): void
    {
        config()->set('services.xendit.callback_token', 'callback-secret');
        $order = $this->createOnlineOrder();
        $headers = ['x-callback-token' => 'callback-secret'];

        $this->postJson(route('xendit.callback'), $this->callbackFor($order, 'EXPIRED'), $headers)
            ->assertOk()
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_EXPIRED);

        $this->postJson(route('xendit.callback'), $this->callbackFor($order, 'EXPIRED'), $headers)
            ->assertOk();

        $this->assertDatabaseHas('products', ['id' => $order->items()->firstOrFail()->product_id, 'stock' => 4]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => Order::STATUS_CANCELLED,
            'payment_status' => Order::PAYMENT_STATUS_EXPIRED,
        ]);
    }

    public function test_invalid_callback_token_is_rejected_without_changes(): void
    {
        config()->set('services.xendit.callback_token', 'callback-secret');
        $order = $this->createOnlineOrder();

        $this->postJson(route('xendit.callback'), $this->callbackFor($order, 'PAID'), [
            'x-callback-token' => 'incorrect-token',
        ])->assertForbidden();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
        ]);
    }

    private function createOnlineOrder(): Order
    {
        $customer = User::factory()->create();
        $product = Product::query()->create([
            'name' => 'Roti Unda', 'slug' => 'roti-unda', 'price' => 25000, 'stock' => 3,
        ]);
        $order = Order::query()->create([
            'user_id' => $customer->id, 'customer_name' => 'Pelanggan Unda',
            'customer_whatsapp' => '+6281234567890', 'pickup_date' => '2026-11-08',
            'pickup_opens_at' => '07:00:00', 'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris', 'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING, 'total_amount' => 25000,
            'payment_expires_at' => now()->addMinutes(15),
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name,
            'unit_price' => $product->price, 'quantity' => 1, 'subtotal' => $product->price,
        ]);

        return $order;
    }

    /** @return array<string, string> */
    private function callbackFor(Order $order, string $status): array
    {
        return [
            'external_id' => 'order-'.$order->id.'-'.$order->created_at->timestamp,
            'status' => $status,
        ];
    }
}
