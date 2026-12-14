<?php

namespace Tests\Feature\Admin;

use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_orders(): void
    {
        $this->get(route('admin.orders.index'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_is_forbidden_from_admin_orders(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.orders.index'))
            ->assertForbidden();
    }

    public function test_admin_filters_orders_by_status_method_search_and_wib_date(): void
    {
        $admin = $this->createAdmin();
        $matchingOrder = $this->createOrder([
            'customer_name' => 'Pelanggan Lokal',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
        ]);
        $matchingOrder->forceFill([
            'created_at' => '2026-11-08 18:30:00',
        ])->save();
        $otherOrder = $this->createOrder([
            'customer_name' => 'Pelanggan Besok',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
        ]);
        $otherOrder->forceFill([
            'created_at' => '2026-11-09 18:30:00',
        ])->save();

        $this->actingAs($admin)
            ->get(route('admin.orders.index', [
                'status' => Order::STATUS_AWAITING_PROCESSING,
                'payment_method' => 'cash',
                'date' => '2026-11-09',
                'search' => 'Pelanggan Lokal',
            ]))
            ->assertOk()
            ->assertSee('Pelanggan Lokal')
            ->assertDontSee('Pelanggan Besok')
            ->assertSee('Menunggu Diproses');
    }

    public function test_admin_order_detail_escapes_customer_and_product_snapshots(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createOrder([
            'customer_name' => '<script>alert(1)</script>',
        ]);
        $this->createOrderItem($order, [
            'product_name' => '<img src=x onerror=alert(1)>',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_admin_can_advance_order_to_packaged(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createOrder([
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), [
                'order_status' => Order::STATUS_PACKAGED,
            ])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('status', 'Status pesanan berhasil diperbarui.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => Order::STATUS_PACKAGED,
        ]);
    }

    public function test_admin_cannot_skip_order_processing_steps(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createOrder([
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.update', $order), [
                'order_status' => Order::STATUS_COMPLETED,
            ])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHasErrors('order_status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
        ]);
    }

    public function test_admin_cannot_complete_an_unpaid_order(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createOrder([
            'order_status' => Order::STATUS_READY_FOR_PICKUP,
            'payment_method' => 'cash',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.update', $order), [
                'order_status' => Order::STATUS_COMPLETED,
            ])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHasErrors('order_status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => Order::STATUS_READY_FOR_PICKUP,
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        ]);
    }

    public function test_admin_confirms_cash_payment_without_changing_order_status(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createOrder([
            'order_status' => Order::STATUS_READY_FOR_PICKUP,
            'payment_method' => 'cash',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.orders.cash-payment', $order))
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('status', 'Pembayaran tunai berhasil dikonfirmasi.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => Order::STATUS_READY_FOR_PICKUP,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
    }

    public function test_admin_cannot_confirm_cash_payment_for_an_online_order(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createOrder([
            'order_status' => Order::STATUS_READY_FOR_PICKUP,
            'payment_method' => 'qris',
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.cash-payment', $order))
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
        ]);
    }

    public function test_cancellation_restores_stock_once_and_preserves_paid_payment_status(): void
    {
        $admin = $this->createAdmin();
        $product = $this->createProduct(['stock' => 3]);
        $order = $this->createOrder([
            'order_status' => Order::STATUS_READY_FOR_PICKUP,
            'payment_method' => 'qris',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $this->createOrderItem($order, [
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 10000,
            'subtotal' => 20000,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), [
                'order_status' => Order::STATUS_CANCELLED,
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 5,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => Order::STATUS_CANCELLED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $this->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.update', $order), [
                'order_status' => Order::STATUS_CANCELLED,
            ])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHasErrors('order_status');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 5,
        ]);
    }

    public function test_cancellation_is_rejected_when_legacy_item_has_no_product_reference(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createOrder([
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
        ]);
        $this->createOrderItem($order);

        $this->actingAs($admin)
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.update', $order), [
                'order_status' => Order::STATUS_CANCELLED,
            ])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHasErrors('order_status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
        ]);
    }

    public function test_product_used_by_an_order_cannot_be_deleted(): void
    {
        $admin = $this->createAdmin();
        $product = $this->createProduct();
        $order = $this->createOrder();
        $this->createOrderItem($order, ['product_id' => $product->id]);

        $this->actingAs($admin)
            ->from(route('admin.products.index'))
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Produk berhasil dihapus.');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertSame($product->id, $order->items()->first()?->product?->id);
    }

    public function test_admin_order_detail_shows_qris_simulator_tools_in_sandbox_mode(): void
    {
        config()->set('services.midtrans.is_production', false);

        $admin = $this->createAdmin();
        $order = $this->createOrder([
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-123/qr-code',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Salin URL QR Simulator')
            ->assertSee('Buka Midtrans QRIS Simulator')
            ->assertSee('https://simulator.sandbox.midtrans.com/qris/index', false)
            ->assertSee('data-copy-qris-url="https://api.sandbox.midtrans.com/v2/qris/trx-123/qr-code"', false);
    }

    public function test_admin_order_detail_hides_qris_simulator_tools_in_production_mode(): void
    {
        config()->set('services.midtrans.is_production', true);

        $admin = $this->createAdmin();
        $order = $this->createOrder([
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-123/qr-code',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertDontSee('Salin URL QR Simulator')
            ->assertDontSee('simulator.sandbox.midtrans.com');
    }

    public function test_admin_order_detail_hides_qris_simulator_tools_when_qris_url_is_empty(): void
    {
        config()->set('services.midtrans.is_production', false);

        $admin = $this->createAdmin();
        $order = $this->createOrder([
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'qris_url' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertDontSee('Salin URL QR Simulator');
    }

    public function test_completing_order_creates_customer_notification_pointing_to_order_detail(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create();
        $order = $this->createOrder([
            'user_id' => $customer->id,
            'order_status' => Order::STATUS_READY_FOR_PICKUP,
            'payment_method' => 'qris',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), [
                'order_status' => Order::STATUS_COMPLETED,
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'order_id' => $order->id,
            'type' => Notification::TYPE_ORDER_COMPLETED,
            'action_url' => route('orders.show', $order, false),
        ]);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createOrder(array $attributes = []): Order
    {
        return Order::query()->create(array_merge([
            'customer_name' => 'Pelanggan Uji',
            'customer_whatsapp' => '081234567890',
            'pickup_date' => '2026-11-09',
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'total_amount' => 10000,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createOrderItem(Order $order, array $attributes = []): OrderItem
    {
        return $order->items()->create(array_merge([
            'product_name' => 'Roti Uji',
            'unit_price' => 10000,
            'quantity' => 1,
            'subtotal' => 10000,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createProduct(array $attributes = []): Product
    {
        return Product::query()->create(array_merge([
            'name' => 'Roti Uji',
            'slug' => 'roti-uji',
            'price' => 10000,
            'stock' => 10,
            'category' => 'Lainnya',
        ], $attributes));
    }
}
