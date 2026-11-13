<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MidtransNotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_settlement_marks_order_paid_and_advances_order_status(): void
    {
        config()->set('services.midtrans.server_key', 'test-server-key');
        $order = $this->createOnlineOrder();
        $notification = $this->notificationFor($order, 'settlement', '200');

        $this->postJson(route('midtrans.notification'), $notification)
            ->assertOk()
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_PAID)
            ->assertJsonPath('order_status', Order::STATUS_AWAITING_PROCESSING);

        $order->refresh();
        $this->assertSame(Order::PAYMENT_STATUS_PAID, $order->payment_status);
        $this->assertSame(Order::STATUS_AWAITING_PROCESSING, $order->order_status);
        $this->assertSame('transaction-123', $order->midtrans_transaction_id);
    }

    public function test_duplicate_expiry_notification_restores_stock_only_once(): void
    {
        config()->set('services.midtrans.server_key', 'test-server-key');
        $order = $this->createOnlineOrder();
        $notification = $this->notificationFor($order, 'expire', '407');

        $this->postJson(route('midtrans.notification'), $notification)
            ->assertOk()
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_EXPIRED);

        $this->postJson(route('midtrans.notification'), $notification)
            ->assertOk()
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_EXPIRED);

        $this->assertDatabaseHas('products', [
            'id' => $order->items()->firstOrFail()->product_id,
            'stock' => 4,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => Order::STATUS_CANCELLED,
            'payment_status' => Order::PAYMENT_STATUS_EXPIRED,
        ]);
    }

    public function test_late_settlement_preserves_cancelled_order_and_records_payment(): void
    {
        config()->set('services.midtrans.server_key', 'test-server-key');
        $order = $this->createOnlineOrder();

        $this->postJson(route('midtrans.notification'), $this->notificationFor($order, 'expire', '407'))
            ->assertOk();

        $this->postJson(route('midtrans.notification'), $this->notificationFor($order, 'settlement', '200'))
            ->assertOk()
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_PAID)
            ->assertJsonPath('order_status', Order::STATUS_CANCELLED);

        $this->assertDatabaseHas('products', [
            'id' => $order->items()->firstOrFail()->product_id,
            'stock' => 4,
        ]);
    }

    public function test_valid_bri_virtual_account_notification_confirms_payment(): void
    {
        config()->set('services.midtrans.server_key', 'test-server-key');
        $order = $this->createOnlineOrder();
        $order->payment_method = 'bri_va';
        $order->save();
        $notification = $this->notificationFor($order, 'settlement', '200');
        $notification['payment_type'] = 'bank_transfer';
        $notification['va_numbers'] = [
            ['bank' => 'bri', 'va_number' => '1234567890123456'],
        ];

        $this->postJson(route('midtrans.notification'), $notification)
            ->assertOk()
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_PAID);
    }

    public function test_invalid_signature_is_rejected_without_changing_order_or_stock(): void
    {
        config()->set('services.midtrans.server_key', 'test-server-key');
        $order = $this->createOnlineOrder();
        $notification = $this->notificationFor($order, 'settlement', '200');
        $notification['signature_key'] = str_repeat('0', 128);

        $this->postJson(route('midtrans.notification'), $notification)
            ->assertForbidden();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $order->items()->firstOrFail()->product_id,
            'stock' => 3,
        ]);
    }

    private function createOnlineOrder(): Order
    {
        $customer = User::factory()->create();
        $product = Product::query()->create([
            'name' => 'Roti Unda',
            'slug' => 'roti-unda',
            'price' => 25000,
            'stock' => 3,
        ]);

        $order = Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => 'Pelanggan Unda',
            'customer_whatsapp' => '+6281234567890',
            'pickup_date' => '2026-11-08',
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'total_amount' => 25000,
            'payment_expires_at' => now()->addMinutes(15),
        ]);
        $order->midtrans_order_id = 'DUNDA-'.$order->id;
        $order->save();

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => $product->price,
            'quantity' => 1,
            'subtotal' => $product->price,
        ]);

        return $order;
    }

    /**
     * @return array<string, mixed>
     */
    private function notificationFor(Order $order, string $status, string $statusCode): array
    {
        $orderId = (string) $order->midtrans_order_id;
        $grossAmount = number_format($order->total_amount, 2, '.', '');

        return [
            'order_id' => $orderId,
            'transaction_id' => 'transaction-123',
            'transaction_status' => $status,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $orderId.$statusCode.$grossAmount.'test-server-key'),
            'payment_type' => 'qris',
        ];
    }
}
