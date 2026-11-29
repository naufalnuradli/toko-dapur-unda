<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_orders_page(): void
    {
        $this->get(route('orders.index'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_only_sees_their_active_orders_by_default(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $activeOrder = $this->createOrder($customer, [
            'order_status' => Order::STATUS_READY_FOR_PICKUP,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $completedOrder = $this->createOrder($customer, [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $otherOrder = $this->createOrder($otherCustomer);

        $activeOrder->items()->create($this->orderItem('Roti Aktif'));
        $completedOrder->items()->create($this->orderItem('Roti Riwayat'));
        $otherOrder->items()->create($this->orderItem('Roti Orang Lain'));

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Pesanan Aktif')
            ->assertSee('Pesanan #'.$activeOrder->id)
            ->assertSee('Roti Aktif')
            ->assertDontSee('Pesanan #'.$completedOrder->id)
            ->assertDontSee('Roti Orang Lain');
    }

    public function test_customer_can_open_history_and_only_completed_orders_offer_review(): void
    {
        $customer = User::factory()->create();
        $completedOrder = $this->createOrder($customer, [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $cancelledOrder = $this->createOrder($customer, [
            'order_status' => Order::STATUS_CANCELLED,
            'payment_status' => Order::PAYMENT_STATUS_FAILED,
        ]);
        $expiredOrder = $this->createOrder($customer, [
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'payment_expires_at' => now()->subMinute(),
        ]);
        $completedOrder->items()->create($this->orderItem('Roti Selesai'));
        $cancelledOrder->items()->create($this->orderItem('Roti Batal'));
        $expiredOrder->items()->create($this->orderItem('Roti Kedaluwarsa'));

        $this->actingAs($customer)
            ->get(route('orders.index', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('Pesanan #'.$completedOrder->id)
            ->assertSee('Pesanan #'.$cancelledOrder->id)
            ->assertSee('Pesanan #'.$expiredOrder->id)
            ->assertSee('Pembayaran berakhir')
            ->assertSee('Beri ulasan')
            ->assertDontSee('Roti Orang Lain');
    }

    public function test_pending_xendit_order_shows_the_continue_payment_action(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer, [
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'xendit_invoice_url' => 'https://checkout.xendit.co/web/test-invoice',
            'payment_expires_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Lanjut bayar')
            ->assertSee($order->xendit_invoice_url, false);
    }

    public function test_completed_order_owner_can_save_a_review(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer, [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $this->actingAs($customer)
            ->put(route('orders.reviews.store', $order), [
                'rating' => 5,
                'body' => 'Rotinya enak dan sangat lembut.',
            ])
            ->assertRedirect(route('orders.index', ['tab' => 'history']));

        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'rating' => 5,
        ]);
    }

    public function test_customer_cannot_review_another_customers_or_incomplete_order(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $completedOrder = $this->createOrder($owner, [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $incompleteOrder = $this->createOrder($otherCustomer, [
            'order_status' => Order::STATUS_READY_FOR_PICKUP,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $this->actingAs($otherCustomer)
            ->put(route('orders.reviews.store', $completedOrder), ['rating' => 5, 'body' => 'Ulasan tidak boleh tersimpan.'])
            ->assertNotFound();

        $this->actingAs($otherCustomer)
            ->put(route('orders.reviews.store', $incompleteOrder), ['rating' => 5, 'body' => 'Ulasan tidak boleh tersimpan.'])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    /** @param array<string, mixed> $overrides */
    private function createOrder(User $customer, array $overrides = []): Order
    {
        return Order::query()->create(array_merge([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '+6281234567890',
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'total_amount' => 18000,
        ], $overrides));
    }

    /** @return array<string, int|string> */
    private function orderItem(string $productName): array
    {
        return [
            'product_name' => $productName,
            'unit_price' => 18000,
            'quantity' => 1,
            'subtotal' => 18000,
        ];
    }
}
