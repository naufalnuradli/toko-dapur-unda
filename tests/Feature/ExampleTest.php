<?php

namespace Tests\Feature;

use App\Models\Product;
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
            ->assertSee('alt="Fudgy Brownies"', false);
    }
}
