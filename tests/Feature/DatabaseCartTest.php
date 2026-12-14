<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class DatabaseCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_customer_adds_updates_and_removes_items_in_carts_table(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct(['stock' => 5]);

        // Add 2 items
        $this->actingAs($customer)
            ->postJson(route('cart.add'), [
                'slug' => $product->slug,
                'quantity' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('allowed', true)
            ->assertJsonPath('cart_count', 1)
            ->assertJsonPath('items.0.slug', $product->slug)
            ->assertJsonPath('items.0.quantity', 2);

        $this->assertDatabaseHas('carts', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        // Add 2 more of the same product -> should increment existing row, not create duplicate
        $this->actingAs($customer)
            ->postJson(route('cart.add'), [
                'slug' => $product->slug,
                'quantity' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('items.0.quantity', 4);

        $this->assertDatabaseCount('carts', 1);
        $this->assertDatabaseHas('carts', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 4,
        ]);

        // Adding beyond stock caps at stock (5)
        $this->actingAs($customer)
            ->postJson(route('cart.add'), [
                'slug' => $product->slug,
                'quantity' => 3,
            ])
            ->assertOk()
            ->assertJsonPath('items.0.quantity', 5);

        $this->assertDatabaseHas('carts', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        // Navbar badge renders DB count without hidden attribute
        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('<span class="cart-count" data-cart-count>1</span>', false);

        // Update quantity via PATCH
        $this->actingAs($customer)
            ->patchJson(route('cart.update'), [
                'slug' => $product->slug,
                'quantity' => 3,
            ])
            ->assertOk()
            ->assertJsonPath('items.0.quantity', 3);

        $this->assertDatabaseHas('carts', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        // Remove item via DELETE
        $this->actingAs($customer)
            ->deleteJson(route('cart.destroy'), [
                'slug' => $product->slug,
            ])
            ->assertOk()
            ->assertJsonPath('cart_count', 0)
            ->assertJsonCount(0, 'items');

        $this->assertDatabaseMissing('carts', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_guest_cart_endpoints_require_authentication_without_session_fallback(): void
    {
        $product = $this->createProduct(['stock' => 6]);

        $this->get(route('cart.index'))
            ->assertRedirect(route('login'));

        $this->postJson(route('cart.add'), [
            'slug' => $product->slug,
            'quantity' => 2,
        ])->assertUnauthorized();

        $this->patchJson(route('cart.update'), [
            'slug' => $product->slug,
            'quantity' => 4,
        ])->assertUnauthorized();

        $this->deleteJson(route('cart.destroy'), [
            'slug' => $product->slug,
        ])->assertUnauthorized();

        $this->assertDatabaseCount('carts', 0);
        $this->assertNull(session('cart'));
    }

    public function test_customer_cart_items_persist_in_database_across_logout_and_relogin(): void
    {
        $customer = User::factory()->create([
            'email' => 'persist-cart@example.test',
            'password' => Hash::make('CorrectPassword!2026'),
        ]);

        $product = $this->createProduct(['slug' => 'roti-persist', 'stock' => 10]);

        $this->actingAs($customer)
            ->postJson(route('cart.add'), [
                'slug' => $product->slug,
                'quantity' => 3,
            ])
            ->assertOk()
            ->assertJsonPath('items.0.quantity', 3);

        $this->actingAs($customer)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('carts', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $this->post(route('login.store'), [
            'email' => 'persist-cart@example.test',
            'password' => 'CorrectPassword!2026',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($customer);
        $this->assertNull(session('cart'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<span class="cart-count" data-cart-count>1</span>', false);
    }

    public function test_checkout_reads_from_database_cart_and_clears_it_on_success(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct(['price' => 15000, 'stock' => 5]);

        Cart::query()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('createQrisCharge');
        });

        $this->actingAs($customer)
            ->postJson(route('checkout.store'), [
                'name' => $customer->name,
                'whatsapp' => '081234567890',
                'payment_method' => 'cash',
            ], ['Idempotency-Key' => (string) Str::uuid()])
            ->assertCreated()
            ->assertJsonPath('total_amount', 30000);

        $this->assertDatabaseMissing('carts', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'total_amount' => 30000,
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
        ]);
    }

    public function test_checkout_preserves_database_cart_when_payment_gateway_fails(): void
    {
        $customer = User::factory()->create();
        $product = $this->createProduct(['price' => 15000, 'stock' => 5]);

        Cart::query()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createQrisCharge')
                ->once()
                ->andThrow(new RuntimeException('Midtrans down'));
        });

        $this->actingAs($customer)
            ->postJson(route('checkout.store'), [
                'name' => $customer->name,
                'whatsapp' => '081234567890',
                'payment_method' => 'qris',
            ], ['Idempotency-Key' => (string) Str::uuid()])
            ->assertStatus(502);

        $this->assertDatabaseHas('carts', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createProduct(array $overrides = []): Product
    {
        return Product::query()->create(array_merge([
            'name' => 'Roti Unda',
            'slug' => 'roti-unda-'.Str::random(5),
            'price' => 15000,
            'stock' => 10,
            'category' => 'Roti Manis',
        ], $overrides));
    }
}
