<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_page_redirects_guests_to_login(): void
    {
        $this->get(route('checkout.show'))
            ->assertRedirect(route('login'));
    }

    public function test_checkout_page_prefills_customer_details_and_payment_options(): void
    {
        $customer = new User([
            'name' => 'Rani Unda',
            'whatsapp' => '+6281234567890',
        ]);

        $this->actingAs($customer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('value="Rani Unda"', false)
            ->assertSee('value="+6281234567890"', false)
            ->assertSee('name="payment_method" value="qris"', false)
            ->assertSee('name="payment_method" value="bri_va"', false)
            ->assertSee('name="payment_method" value="cash"', false)
            ->assertSee('data-checkout-form', false)
            ->assertSee('action="'.route('checkout.store').'"', false)
            ->assertDontSee('name="price"', false);
    }

    public function test_checkout_page_loads_product_details_from_the_database_catalog(): void
    {
        $customer = User::factory()->create();
        Product::query()->create([
            'name' => 'Roti Uji',
            'slug' => 'roti-uji',
            'price' => 18000,
            'stock' => 12,
            'image' => 'products/roti-uji.jpg',
            'category' => 'Roti Manis',
        ]);

        $this->actingAs($customer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('roti-uji', false)
            ->assertSee('Roti Uji', false)
            ->assertSee('18.000', false)
            ->assertSee('roti-uji.jpg', false);
    }

    public function test_customer_sees_qris_payment_action_for_their_pending_order(): void
    {
        $this->travelTo('2026-11-08 07:00:00 Asia/Jakarta');
        $customer = User::factory()->create();
        $order = $this->createOnlineOrder($customer);

        $this->actingAs($customer)
            ->get(route('checkout.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee(route('customer.orders.qris', $order), false)
            ->assertSee('Bayar dengan QRIS')
            ->assertDontSee('data-snap-pay', false)
            ->assertDontSee('snap.js', false);
    }

    public function test_customer_sees_bri_va_payment_action_for_their_pending_order(): void
    {
        $this->travelTo('2026-11-08 07:00:00 Asia/Jakarta');
        $customer = User::factory()->create();
        $order = Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => 'Pelanggan Unda',
            'customer_whatsapp' => '+6281234567890',
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'bri_va',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'total_amount' => 15000,
            'midtrans_order_id' => 'DUNDA-2',
            'va_number' => '8881000012345678',
            'va_bank' => 'bri',
            'payment_expires_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($customer)
            ->get(route('checkout.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee(route('customer.orders.va', $order), false)
            ->assertSee('Bayar dengan BRI Virtual Account')
            ->assertDontSee('data-snap-pay', false)
            ->assertDontSee('snap.js', false);
    }

    public function test_customer_cannot_view_another_customers_pending_payment_order(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $order = $this->createOnlineOrder($owner);

        $this->actingAs($otherCustomer)
            ->get(route('checkout.show', ['order' => $order->id]))
            ->assertNotFound();
    }

    private function createOnlineOrder(User $customer): Order
    {
        return Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => 'Pelanggan Unda',
            'customer_whatsapp' => '+6281234567890',
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'total_amount' => 15000,
            'midtrans_order_id' => 'DUNDA-1',
            'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/test/qr-code',
            'payment_expires_at' => now()->addMinutes(15),
        ]);
    }
}
