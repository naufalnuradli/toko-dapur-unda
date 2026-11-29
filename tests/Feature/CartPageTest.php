<?php

namespace Tests\Feature;

use App\Models\Product;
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
        $response = $this->get(route('cart.index'));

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

    public function test_shared_cart_toast_is_rendered_on_customer_pages(): void
    {
        $urls = [
            route('home'),
            route('products.show', ['slug' => 'roti-uji']),
            route('cart.index'),
        ];

        foreach ($urls as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="cart-toast"', false)
                ->assertSee('role="status"', false)
                ->assertSee('aria-atomic="true"', false);
        }
    }

    public function test_shared_navigation_renders_on_all_customer_pages_without_header_search(): void
    {
        $urls = [
            route('home'),
            route('products.show', ['slug' => 'roti-uji']),
            route('cart.index'),
            route('login'),
            route('register'),
        ];

        foreach ($urls as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="primary-nav"', false)
                ->assertSee('class="mobile-bottom-nav"', false)
                ->assertSee('class="cart-count" data-cart-count hidden', false)
                ->assertSee('class="notification-button desktop-notification-link"', false)
                ->assertSee('aria-label="Notifikasi"', false)
                ->assertSee('aria-label="Menu profil"', false)
                ->assertSee('href="'.route('home').'#katalog"', false)
                ->assertSee('href="'.route('orders.index').'"', false)
                ->assertSee('href="'.route('home').'#notifikasi"', false)
                ->assertDontSee('header-search', false);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-product-search', false);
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
