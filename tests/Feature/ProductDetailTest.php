<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['fudgy-brownies', 'Fudgy Brownies', 'Roti Manis', 18000, 12],
            ['roti-bluder-nuttela', 'Roti Bluder Nuttela', 'Roti Bluder', 24000, 4],
            ['kopi-oentoenk', 'Kopi oentoenk', 'Minuman', 16500, 10],
            ['bolu-pandan-almond', 'Bolu Pandan Almond', 'Roti Manis', 22000, 8],
            ['roti-sarang-lebah', 'Roti Sarang Lebah', 'Pastry', 21000, 6],
            ['roti-abon', 'Roti Abon', 'Roti Gurih', 19500, 4],
        ] as [$slug, $name, $category, $price, $stock]) {
            Product::query()->create([
                'slug' => $slug,
                'name' => $name,
                'category' => $category,
                'price' => $price,
                'stock' => $stock,
            ]);
        }
    }

    public function test_product_catalog_is_loaded_from_database_with_unique_slugs(): void
    {
        $products = Product::all();
        $slugs = $products->pluck('slug')->all();

        $this->assertSame(6, $products->count());
        $this->assertSame(count($slugs), count(array_unique($slugs)));
    }

    public function test_homepage_links_each_product_card_to_its_detail_page(): void
    {
        $products = Product::all();
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('<section id="katalog" class="catalog-section"', false)
            ->assertSee('id="catalog-title"', false)
            ->assertSee('<section class="product-grid-viewport" aria-label="Katalog roti" tabindex="0">', false);

        foreach ($products as $product) {
            $response->assertSee(
                'data-product-url="'.route('products.show', ['slug' => $product->slug]).'"',
                false,
            );
            $response->assertSee(
                'href="'.route('products.show', ['slug' => $product->slug]).'"',
                false,
            );
            $response->assertSee(
                'aria-label="Lihat detail '.$product->name.'"',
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
            ->assertDontSee('href="'.route('cart.index').'"', false)
            ->assertDontSee('href="'.route('home').'#katalog">Beranda &amp; Katalog</a>', false);
    }

    public function test_each_database_product_renders_the_correct_detail_page(): void
    {
        foreach (Product::all() as $product) {
            $this->get(route('products.show', ['slug' => $product->slug]))
                ->assertOk()
                ->assertSee($product->name)
                ->assertSee($product->category)
                ->assertSee('Rp '.number_format($product->price, 0, ',', '.'))
                ->assertSee('Produk siap diambil di outlet.');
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
        $product = Product::query()->create([
            'name' => 'Produk Habis',
            'slug' => 'produk-habis',
            'price' => 10000,
            'stock' => 0,
            'category' => 'Lainnya',
        ]);

        $response = $this->view('customer.products.show', [
            'product' => $product,
            'products' => Product::all(),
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
