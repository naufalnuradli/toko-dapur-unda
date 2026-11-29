<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['fudgy-brownies', 'Fudgy Brownies', 18000],
            ['roti-bluder-nuttela', 'Roti Bluder Nuttela', 24000],
            ['kopi-oentoenk', 'Kopi oentoenk', 16500],
            ['bolu-pandan-almond', 'Bolu Pandan Almond', 22000],
            ['roti-sarang-lebah', 'Roti Sarang Lebah', 21000],
            ['roti-abon', 'Roti Abon', 19500],
        ] as [$slug, $name, $price]) {
            Product::query()->create([
                'slug' => $slug,
                'name' => $name,
                'price' => $price,
                'stock' => 10,
                'category' => 'Lainnya',
            ]);
        }
    }

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('Kehangatan Roti Segar')
            ->assertSee('Fudgy Brownies')
            ->assertSee('Roti Bluder Nuttela')
            ->assertSee('Kopi oentoenk')
            ->assertSee('Bolu Pandan Almond')
            ->assertSee('Roti Sarang Lebah')
            ->assertSee('Roti Abon');
    }

    public function test_homepage_uses_utf8_and_accessible_catalog_controls(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('<meta charset="utf-8">', false)
            ->assertSee('© 2026 Toko Dapur Unda. Seluruh hak cipta dilindungi.')
            ->assertSee('Bakery Ordering System <span aria-hidden="true">•</span> Pickup Point', false)
            ->assertDontSee('aria-label="Cari roti dan pastry"', false)
            ->assertSee('aria-label="Cari nama roti"', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('alt="Aneka roti dan pastry di rak utama Dapur Unda"', false)
            ->assertSee('alt="Fudgy Brownies"', false)
            ->assertSee('data-featured-category', false)
            ->assertSee('Pertanyaan yang sering diajukan')
            ->assertSee('Belum ada ulasan dari pesanan yang selesai.')
            ->assertDontSee('Contoh ulasan');
    }

    public function test_homepage_only_shows_reviews_from_paid_completed_orders(): void
    {
        $customer = User::factory()->create(['name' => 'Siti Aminah']);
        $completedOrder = $this->createOrderForReview($customer, [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $incompleteOrder = $this->createOrderForReview($customer, [
            'order_status' => Order::STATUS_READY_FOR_PICKUP,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $completedOrder->items()->create([
            'product_name' => 'Roti Bluder',
            'unit_price' => 24000,
            'quantity' => 1,
            'subtotal' => 24000,
        ]);

        Review::query()->create([
            'order_id' => $completedOrder->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'body' => 'Rotinya lembut dan baru dipanggang.',
        ]);
        Review::query()->create([
            'order_id' => $incompleteOrder->id,
            'user_id' => $customer->id,
            'rating' => 1,
            'body' => 'Ulasan pesanan belum selesai.',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('Pembeli Roti Bluder')
            ->assertSee('Rotinya lembut dan baru dipanggang.')
            ->assertDontSee('Ulasan pesanan belum selesai.');
    }

    public function test_homepage_shows_the_authenticated_customers_active_xendit_order(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $order = $this->createPendingXenditOrder($customer);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Pesanan aktif Anda')
            ->assertDontSee($order->xendit_invoice_url);

        $this->actingAs($otherCustomer)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Pesanan aktif Anda')
            ->assertDontSee($order->xendit_invoice_url);

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Pesanan aktif Anda')
            ->assertSee('#'.$order->id)
            ->assertSee('Rp 25.000')
            ->assertSee($order->xendit_invoice_url, false);
    }

    public function test_homepage_does_not_show_expired_xendit_orders(): void
    {
        $customer = User::factory()->create();
        $order = $this->createPendingXenditOrder($customer, [
            'payment_expires_at' => now()->subMinute(),
        ]);

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Pesanan aktif Anda')
            ->assertDontSee($order->xendit_invoice_url);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createPendingXenditOrder(User $customer, array $overrides = []): Order
    {
        return Order::query()->create(array_merge([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '+6281234567890',
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'total_amount' => 25000,
            'xendit_invoice_url' => 'https://checkout.xendit.co/web/test-active-order',
            'payment_expires_at' => now()->addMinutes(15),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createOrderForReview(User $customer, array $overrides = []): Order
    {
        return Order::query()->create(array_merge([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '+6281234567890',
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 24000,
        ], $overrides));
    }
}
