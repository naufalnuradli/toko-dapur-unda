<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPreviewModeTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::query()->create([
            'name' => 'Roti Sourdough',
            'slug' => 'roti-sourdough',
            'price' => 25000,
            'stock' => 10,
            'category' => 'Roti Artisan',
        ]);
    }

    public function test_admin_sees_view_only_preview_on_storefront_homepage(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('home'));

        $response
            ->assertOk()
            ->assertSee('Roti Sourdough')
            ->assertSee('Kembali ke Admin')
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('Mode Pratinjau')
            ->assertDontSee('data-cart-link', false)
            ->assertDontSee('data-du-notif-wrapper', false)
            ->assertDontSee('data-cart-add', false);
    }

    public function test_admin_sees_view_only_preview_on_product_detail_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('products.show', ['slug' => $this->product->slug]));

        $response
            ->assertOk()
            ->assertSee('Roti Sourdough')
            ->assertSee('Mode Pratinjau')
            ->assertDontSee('data-add-to-cart', false);
    }

    public function test_admin_is_blocked_from_cart_and_checkout_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('cart.index'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('warning', 'Akun admin tidak dapat melakukan pemesanan.');

        $this->actingAs($admin)
            ->get(route('checkout.show'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('warning', 'Akun admin tidak dapat melakukan pemesanan.');
    }

    public function test_admin_cannot_submit_checkout_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $payload = [
            'name' => 'Admin Toko',
            'whatsapp' => '081234567890',
            'payment_method' => 'cash',
            'items' => [
                ['slug' => $this->product->slug, 'quantity' => 1],
            ],
        ];

        $this->actingAs($admin)
            ->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
            ->post(route('checkout.store'), $payload)
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('warning', 'Akun admin tidak dapat melakukan pemesanan.');

        $this->actingAs($admin)
            ->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
            ->postJson(route('checkout.store'), $payload)
            ->assertForbidden()
            ->assertJson(['message' => 'Akun admin tidak dapat melakukan pemesanan.']);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_guest_hides_cart_navbar_while_customer_sees_cart_and_purchase_actions(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-cart-link', false)
            ->assertDontSee('data-du-notif-wrapper', false)
            ->assertSee('data-cart-add', false)
            ->assertDontSee('Kembali ke Admin')
            ->assertDontSee('Mode Pratinjau');

        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('data-cart-link', false)
            ->assertSee('data-du-notif-wrapper', false)
            ->assertSee('data-cart-add', false)
            ->assertDontSee('Kembali ke Admin')
            ->assertDontSee('Mode Pratinjau');
    }
}
