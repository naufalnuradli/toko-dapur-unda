<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class FeaturedCategoriesThumbnailTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_picks_the_top_selling_product_image_in_a_category(): void
    {
        $customer = User::factory()->create();

        $firstProduct = $this->createProduct('Roti Biasa', 'Roti Manis', 'roti-biasa.png');
        $bestSeller = $this->createProduct('Roti Bluder', 'Roti Manis', 'roti-bluder.png');

        $orderOne = $this->createOrder($customer, Order::STATUS_COMPLETED);
        $orderOne->items()->create([
            'product_id' => $firstProduct->id,
            'product_name' => $firstProduct->name,
            'unit_price' => $firstProduct->price,
            'quantity' => 3,
            'subtotal' => $firstProduct->price * 3,
        ]);
        $orderOne->items()->create([
            'product_id' => $bestSeller->id,
            'product_name' => $bestSeller->name,
            'unit_price' => $bestSeller->price,
            'quantity' => 2,
            'subtotal' => $bestSeller->price * 2,
        ]);

        $orderTwo = $this->createOrder($customer, Order::STATUS_AWAITING_PROCESSING);
        $orderTwo->items()->create([
            'product_id' => $bestSeller->id,
            'product_name' => $bestSeller->name,
            'unit_price' => $bestSeller->price,
            'quantity' => 4,
            'subtotal' => $bestSeller->price * 4,
        ]);

        $response = $this->get(route('home'));
        $response->assertOk();

        /** @var Collection<int, array<string, mixed>> $featuredCategories */
        $featuredCategories = $response->viewData('featuredCategories');
        $category = $featuredCategories->firstWhere('name', 'Roti Manis');

        $this->assertNotNull($category);
        $this->assertSame(asset('images/homepage/roti-bluder.png'), $category['image_url']);
        $response->assertSee('src="'.asset('images/homepage/roti-bluder.png').'"', false);
    }

    public function test_it_ignores_cancelled_orders_when_ranking_sales(): void
    {
        $customer = User::factory()->create();

        $cancelledLeader = $this->createProduct('Roti Cancelled', 'Roti Manis', 'roti-cancelled.png');
        $validLeader = $this->createProduct('Roti Laris', 'Roti Manis', 'roti-laris.png');

        $cancelledOrder = $this->createOrder($customer, Order::STATUS_CANCELLED);
        $cancelledOrder->items()->create([
            'product_id' => $cancelledLeader->id,
            'product_name' => $cancelledLeader->name,
            'unit_price' => $cancelledLeader->price,
            'quantity' => 50,
            'subtotal' => $cancelledLeader->price * 50,
        ]);

        $validOrder = $this->createOrder($customer, Order::STATUS_COMPLETED);
        $validOrder->items()->create([
            'product_id' => $validLeader->id,
            'product_name' => $validLeader->name,
            'unit_price' => $validLeader->price,
            'quantity' => 5,
            'subtotal' => $validLeader->price * 5,
        ]);

        $response = $this->get(route('home'));
        $response->assertOk();

        /** @var Collection<int, array<string, mixed>> $featuredCategories */
        $featuredCategories = $response->viewData('featuredCategories');
        $category = $featuredCategories->firstWhere('name', 'Roti Manis');

        $this->assertNotNull($category);
        $this->assertSame(asset('images/homepage/roti-laris.png'), $category['image_url']);
        $response->assertSee('src="'.asset('images/homepage/roti-laris.png').'"', false);
    }

    public function test_it_falls_back_to_next_top_selling_product_with_image_when_rank_one_has_null_image(): void
    {
        $customer = User::factory()->create();

        $rankOneNoImage = $this->createProduct('Roti Tanpa Foto', 'Roti Manis', null);
        $rankTwoWithImage = $this->createProduct('Roti Kedua', 'Roti Manis', 'roti-kedua.png');
        $rankThreeWithImage = $this->createProduct('Roti Ketiga', 'Roti Manis', 'roti-ketiga.png');

        $order = $this->createOrder($customer, Order::STATUS_COMPLETED);
        $order->items()->create([
            'product_id' => $rankOneNoImage->id,
            'product_name' => $rankOneNoImage->name,
            'unit_price' => $rankOneNoImage->price,
            'quantity' => 20,
            'subtotal' => $rankOneNoImage->price * 20,
        ]);
        $order->items()->create([
            'product_id' => $rankTwoWithImage->id,
            'product_name' => $rankTwoWithImage->name,
            'unit_price' => $rankTwoWithImage->price,
            'quantity' => 7,
            'subtotal' => $rankTwoWithImage->price * 7,
        ]);
        $order->items()->create([
            'product_id' => $rankThreeWithImage->id,
            'product_name' => $rankThreeWithImage->name,
            'unit_price' => $rankThreeWithImage->price,
            'quantity' => 2,
            'subtotal' => $rankThreeWithImage->price * 2,
        ]);

        $response = $this->get(route('home'));
        $response->assertOk();

        /** @var Collection<int, array<string, mixed>> $featuredCategories */
        $featuredCategories = $response->viewData('featuredCategories');
        $category = $featuredCategories->firstWhere('name', 'Roti Manis');

        $this->assertNotNull($category);
        $this->assertSame(asset('images/homepage/roti-kedua.png'), $category['image_url']);
        $response->assertSee('src="'.asset('images/homepage/roti-kedua.png').'"', false);
    }

    public function test_it_falls_back_to_first_product_with_image_when_no_imaged_products_have_sales(): void
    {
        $customer = User::factory()->create();

        $soldWithoutImage = $this->createProduct('Kue Tanpa Foto', 'Kue Basah', null);
        $unsoldWithImage = $this->createProduct('Bolu Pandan', 'Kue Basah', 'bolu-pandan-almond.png');
        $this->createProduct('Fudgy Brownies', 'Kue Basah', 'fudgy-brownies.png');

        $order = $this->createOrder($customer, Order::STATUS_COMPLETED);
        $order->items()->create([
            'product_id' => $soldWithoutImage->id,
            'product_name' => $soldWithoutImage->name,
            'unit_price' => $soldWithoutImage->price,
            'quantity' => 10,
            'subtotal' => $soldWithoutImage->price * 10,
        ]);

        $response = $this->get(route('home'));
        $response->assertOk();

        /** @var Collection<int, array<string, mixed>> $featuredCategories */
        $featuredCategories = $response->viewData('featuredCategories');
        $category = $featuredCategories->firstWhere('name', 'Kue Basah');

        $this->assertNotNull($category);
        $this->assertSame(asset('images/homepage/'.$unsoldWithImage->image), $category['image_url']);
        $response->assertSee('src="'.asset('images/homepage/'.$unsoldWithImage->image).'"', false);
    }

    public function test_it_falls_back_to_default_placeholder_when_all_products_in_category_have_null_image(): void
    {
        $this->createProduct('Produk Kosong 1', 'Pastry', null);
        $this->createProduct('Produk Kosong 2', 'Pastry', null);

        $response = $this->get(route('home'));
        $response->assertOk();

        /** @var Collection<int, array<string, mixed>> $featuredCategories */
        $featuredCategories = $response->viewData('featuredCategories');
        $category = $featuredCategories->firstWhere('name', 'Pastry');

        $this->assertNotNull($category);
        $this->assertSame(asset('images/homepage/hero-rack.png'), $category['image_url']);
        $response->assertSee('src="'.asset('images/homepage/hero-rack.png').'"', false);
    }

    public function test_it_resolves_storage_product_images_and_caps_featured_categories_to_four(): void
    {
        $this->createProduct('Item 1', 'Kategori 1', 'products/sample-uploaded.jpg');
        $this->createProduct('Item 2', 'Kategori 2', 'roti-abon.png');
        $this->createProduct('Item 3', 'Kategori 3', 'kopi-oentoenk.png');
        $this->createProduct('Item 4', 'Kategori 4', 'roti-sarang-lebah.png');
        $this->createProduct('Item 5', 'Kategori 5', 'fudgy-brownies.png');

        $response = $this->get(route('home'));
        $response->assertOk();

        /** @var Collection<int, array<string, mixed>> $featuredCategories */
        $featuredCategories = $response->viewData('featuredCategories');

        $this->assertCount(4, $featuredCategories);
        $this->assertSame(
            asset('storage/products/sample-uploaded.jpg'),
            $featuredCategories->firstWhere('name', 'Kategori 1')['image_url']
        );
        $response->assertSee('src="'.asset('storage/products/sample-uploaded.jpg').'"', false);
    }

    private function createProduct(string $name, string $category, ?string $image): Product
    {
        static $counter = 1;
        $counter++;

        return Product::query()->create([
            'name' => $name,
            'slug' => str($name)->slug().'-'.$counter,
            'price' => 20000,
            'stock' => 10,
            'category' => $category,
            'image' => $image,
        ]);
    }

    private function createOrder(User $customer, string $orderStatus): Order
    {
        return Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '+6281234567890',
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => $orderStatus,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 20000,
        ]);
    }
}
