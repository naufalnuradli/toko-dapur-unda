<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_add_to_cart_and_homepage_renders_login_modal(): void
    {
        $product = $this->createProduct();

        $this->postJson(route('cart.add'), [
            'slug' => $product->slug,
            'quantity' => 1,
        ])->assertUnauthorized();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="guest-login-modal"', false)
            ->assertSee('Silakan Masuk Terlebih Dahulu')
            ->assertSee('Masuk / Login')
            ->assertSee('Kembali')
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_customer_with_active_order_is_blocked_from_adding_to_cart_and_checkout(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct();

        $activeOrder = Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '081234567890',
            'pickup_date' => now('Asia/Jakarta')->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'total_amount' => 15000,
        ]);

        $orderCode = $activeOrder->orderCode();
        $orderUrl = route('orders.show', $activeOrder);

        $this->actingAs($customer)
            ->postJson(route('cart.add'), [
                'slug' => $product->slug,
                'quantity' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'ACTIVE_ORDER_EXISTS')
            ->assertJsonPath('order_code', $orderCode)
            ->assertJsonPath('order_url', $orderUrl)
            ->assertJsonPath('active_order_id', $activeOrder->id)
            ->assertJsonPath('active_order_code', $orderCode)
            ->assertJsonPath('active_order_url', $orderUrl);

        $this->actingAs($customer)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson(route('checkout.store'), [
                'name' => $customer->name,
                'whatsapp' => '081234567890',
                'payment_method' => 'cash',
                'items' => [
                    ['slug' => $product->slug, 'quantity' => 1],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'ACTIVE_ORDER_EXISTS')
            ->assertJsonPath('order_code', $orderCode)
            ->assertJsonPath('order_url', $orderUrl)
            ->assertJsonPath('active_order_id', $activeOrder->id)
            ->assertJsonPath('active_order_code', $orderCode);

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="duActiveOrderModal"', false)
            ->assertSee('Pesanan Sebelumnya Masih Aktif')
            ->assertSee('Lihat Pesanan')
            ->assertSee('Kembali')
            ->assertDontSee('data-active-order-banner', false);

        $this->actingAs($customer)
            ->from(route('home'))
            ->get(route('checkout.show'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('active_order_modal', [
                'order_code' => $orderCode,
                'order_url' => $orderUrl,
            ]);
    }

    public function test_customer_with_completed_cancelled_or_expired_order_can_order_again(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct(['stock' => 20]);

        Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '081234567890',
            'pickup_date' => now('Asia/Jakarta')->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 15000,
        ]);

        Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '081234567890',
            'pickup_date' => now('Asia/Jakarta')->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_EXPIRED,
            'total_amount' => 15000,
            'payment_expires_at' => now()->subHour(),
        ]);

        $this->actingAs($customer)
            ->postJson(route('cart.add'), [
                'slug' => $product->slug,
                'quantity' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('allowed', true);

        $this->actingAs($customer)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson(route('checkout.store'), [
                'name' => $customer->name,
                'whatsapp' => '081234567890',
                'payment_method' => 'cash',
                'items' => [
                    ['slug' => $product->slug, 'quantity' => 2],
                ],
            ])
            ->assertCreated();
    }

    public function test_admin_soft_deletes_ordered_product_without_breaking_receipts_or_reports(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $customer = User::factory()->create();
        $product = $this->createProduct([
            'name' => 'Roti Sisir Spesial',
            'slug' => 'roti-sisir-spesial',
            'price' => 20000,
            'stock' => 10,
        ]);

        $order = Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '081234567890',
            'pickup_date' => now('Asia/Jakarta')->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 40000,
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 20000,
            'quantity' => 2,
            'subtotal' => 40000,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Produk berhasil dihapus.');

        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Roti Sisir Spesial');

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee('Roti Sisir Spesial');

        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Roti Sisir Spesial');

        $this->actingAs($customer)
            ->get(route('orders.receipt', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['period' => 'all']))
            ->assertOk()
            ->assertSee('Roti Sisir Spesial');

        $this->actingAs($admin)
            ->get(route('admin.reports.export.pdf', ['period' => 'all']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('admin.reports.export.excel', ['period' => 'all']))
            ->assertOk();

        // Creating a new product with the same name avoids slug unique constraint collision.
        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Roti Sisir Spesial',
                'price' => '22000',
                'stock' => '5',
                'category' => 'Roti Manis',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'slug' => 'roti-sisir-spesial-2',
            'deleted_at' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createProduct(array $overrides = []): Product
    {
        return Product::query()->create(array_merge([
            'name' => 'Roti Uji Bisnis',
            'slug' => 'roti-uji-bisnis-'.Str::random(5),
            'price' => 15000,
            'stock' => 10,
            'category' => 'Roti Manis',
        ], $overrides));
    }
}
