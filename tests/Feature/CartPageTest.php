<?php

namespace Tests\Feature;

use App\Support\ProductCatalog;
use Tests\TestCase;

class CartPageTest extends TestCase
{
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
            ->assertSee('Checkout belum tersedia; pemesanan masih berupa simulasi.')
            ->assertSee('href="'.route('cart.index').'"', false)
            ->assertSee('Outlet &amp; Jam Operasional', false);

        foreach (ProductCatalog::all() as $product) {
            $response->assertSee($product['slug']);
        }
    }

    public function test_shared_cart_toast_is_rendered_on_customer_pages(): void
    {
        $urls = [
            route('home'),
            route('products.show', ['slug' => 'fudgy-brownies']),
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

    public function test_homepage_cart_buttons_use_catalog_slugs_and_add_one_item(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();

        foreach (ProductCatalog::all() as $product) {
            $response
                ->assertSee('data-cart-add', false)
                ->assertSee('data-product-slug="'.$product['slug'].'"', false)
                ->assertSee('data-product-quantity="1"', false);
        }
    }
}
