<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Product::query()->create([
            'name' => 'Roti Uji',
            'slug' => 'roti-uji',
            'price' => 18000,
            'stock' => 12,
            'category' => 'Roti Manis',
        ]);
    }

    public function test_cart_page_renders_shared_layout_and_catalog_data(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->get(route('cart.index'));

        $response
            ->assertOk()
            ->assertSee('Keranjang')
            ->assertSee('data-cart-page', false)
            ->assertSee('data-cart-toast', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('data-cart-empty', false)
            ->assertSee('data-cart-content', false)
            ->assertSee('window.customerProductCatalog', false)
            ->assertSee('customer-cart.js')
            ->assertSee('data-cart-checkout', false)
            ->assertSee('data-checkout-url="'.route('checkout.show').'"', false)
            ->assertSee('Pembayaran dan stok akan diverifikasi saat pesanan dibuat.')
            ->assertSee('href="'.route('cart.index').'"', false)
            ->assertSee('Outlet &amp; Jam Operasional', false);

        $response->assertSee('roti-uji');
    }

    public function test_guest_is_redirected_to_login_when_visiting_cart_page(): void
    {
        $this->get(route('cart.index'))
            ->assertRedirect(route('login'));
    }

    public function test_shared_cart_toast_is_rendered_on_customer_pages(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $urls = [
            route('home'),
            route('products.show', ['slug' => 'roti-uji']),
            route('cart.index'),
        ];

        foreach ($urls as $url) {
            $this->actingAs($customer)->get($url)
                ->assertOk()
                ->assertSee('class="cart-toast"', false)
                ->assertSee('role="status"', false)
                ->assertSee('aria-atomic="true"', false);
        }
    }

    public function test_guest_navbar_hides_cart_and_notification_icons_and_shows_auth_links(): void
    {
        $urls = [
            route('home'),
            route('products.show', ['slug' => 'roti-uji']),
            route('login'),
            route('register'),
        ];

        foreach ($urls as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="primary-nav"', false)
                ->assertSee('class="mobile-bottom-nav"', false)
                ->assertSee('href="'.route('login').'"', false)
                ->assertSee('href="'.route('register').'"', false)
                ->assertDontSee('data-cart-link', false)
                ->assertDontSee('data-cart-count', false)
                ->assertDontSee('data-du-notif-wrapper', false)
                ->assertDontSee('mobile-cart-link', false)
                ->assertDontSee('desktop-notification-link', false)
                ->assertDontSee('header-search', false);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-product-search', false);
    }

    public function test_authenticated_customer_navbar_shows_cart_and_notification_icons(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $urls = [
            route('home'),
            route('products.show', ['slug' => 'roti-uji']),
            route('cart.index'),
        ];

        foreach ($urls as $url) {
            $this->actingAs($customer)->get($url)
                ->assertOk()
                ->assertSee('class="primary-nav"', false)
                ->assertSee('class="mobile-bottom-nav"', false)
                ->assertSee('data-cart-link', false)
                ->assertSee('class="cart-count" data-cart-count hidden', false)
                ->assertSee('data-du-notif-wrapper', false)
                ->assertSee('mobile-cart-link', false)
                ->assertSee('aria-label="Menu profil"', false)
                ->assertSee('href="'.route('home').'#katalog"', false)
                ->assertSee('href="'.route('orders.index').'"', false)
                ->assertDontSee('header-search', false);
        }
    }

    public function test_homepage_cart_buttons_use_catalog_slugs_and_add_one_item(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();

        $response
            ->assertSee('data-cart-add', false)
            ->assertSee('data-product-slug="roti-uji"', false)
            ->assertSee('data-product-quantity="1"', false);
    }
}
