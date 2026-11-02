<?php

namespace Tests\Feature;

use App\Support\ProductCatalog;
use Tests\TestCase;

class ProductDetailTest extends TestCase
{
    public function test_product_catalog_contains_six_products_with_unique_slugs(): void
    {
        $products = ProductCatalog::all();
        $slugs = array_column($products, 'slug');

        $this->assertSame(6, count($products));
        $this->assertSame(count($slugs), count(array_unique($slugs)));
    }

    public function test_homepage_links_each_product_card_to_its_detail_page(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('<h2 class="catalog-heading" id="katalog">Katalog</h2>', false)
            ->assertSee('<section class="product-grid-viewport" aria-label="Katalog roti" tabindex="0">', false);

        foreach (ProductCatalog::all() as $product) {
            $response->assertSee(
                'data-product-url="'.route('products.show', ['slug' => $product['slug']]).'"',
                false,
            );
            $response->assertSee(
                'href="'.route('products.show', ['slug' => $product['slug']]).'"',
                false,
            );
            $response->assertSee(
                'aria-label="Lihat detail '.$product['name'].'"',
                false,
            );
        }
    }

    public function test_header_links_home_and_catalog_from_product_detail(): void
    {
        $response = $this->get(route('products.show', ['slug' => 'fudgy-brownies']));

        $response
            ->assertOk()
            ->assertSee('href="'.route('home').'">Beranda</a>', false)
            ->assertSee('href="'.route('home').'#katalog">Katalog</a>', false)
            ->assertSee('href="'.route('cart.index').'"', false)
            ->assertDontSee('href="'.route('home').'#katalog">Beranda &amp; Katalog</a>', false);
    }

    public function test_each_product_slug_renders_the_correct_detail_page(): void
    {
        foreach (ProductCatalog::all() as $product) {
            $this->get(route('products.show', ['slug' => $product['slug']]))
                ->assertOk()
                ->assertSee($product['name'])
                ->assertSee($product['category'])
                ->assertSee('Rp '.$product['price'])
                ->assertSee($product['description']);
        }
    }

    public function test_product_detail_reuses_customer_header_and_footer_and_marks_missing_facts(): void
    {
        $response = $this->get(route('products.show', ['slug' => 'fudgy-brownies']));

        $response
            ->assertOk()
            ->assertSee('Navigasi utama')
            ->assertSee('Outlet &amp; Jam Operasional', false)
            ->assertSee('© 2026 Toko Dapur Unda. Seluruh hak cipta dilindungi.')
            ->assertSee('Komposisi')
            ->assertSee('Informasi Nutrisi')
            ->assertSee('Informasi Tambahan')
            ->assertSee('Informasi belum tersedia.')
            ->assertSee('id="product-quantity"', false)
            ->assertSee('value="1"', false)
            ->assertSee('data-quantity-decrease', false)
            ->assertSee('data-quantity-increase', false)
            ->assertSee('id="quantity-help"', false)
            ->assertSee('role="status"', false)
            ->assertSee('aria-live="polite"', false);
    }

    public function test_product_purchase_controls_are_disabled_when_stock_is_empty(): void
    {
        $product = ProductCatalog::findBySlug('fudgy-brownies');
        $this->assertIsArray($product);
        $product['stock_quantity'] = 0;

        $response = $this->view('customer.products.show', [
            'product' => $product,
            'products' => ProductCatalog::all(),
        ]);
        $normalizedHtml = preg_replace('/\s+/', ' ', (string) $response);

        $response->assertSee('Stok produk sedang habis.');
        $this->assertIsString($normalizedHtml);
        $this->assertSame(1, preg_match('/<input\b[^>]*value="1"[^>]*data-product-quantity[^>]*disabled[^>]*>/', $normalizedHtml));
        $this->assertSame(1, preg_match('/<button\b[^>]*data-quantity-decrease[^>]*disabled[^>]*>/', $normalizedHtml));
        $this->assertSame(1, preg_match('/<button\b[^>]*data-quantity-increase[^>]*disabled[^>]*>/', $normalizedHtml));
        $this->assertSame(1, preg_match('/<input\b[^>]*data-product-quantity[^>]*disabled[^>]*>/', $normalizedHtml));
        $this->assertSame(1, preg_match('/<button\b[^>]*data-add-to-cart[^>]*disabled[^>]*>/', $normalizedHtml));
    }

    public function test_unknown_product_slug_returns_not_found(): void
    {
        $this->get('/produk/produk-tidak-terdaftar')
            ->assertNotFound();
    }
}
