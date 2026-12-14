<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_seeds_all_43_products_with_details_categories_images_and_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(43, Product::query()->count());

        $expectedCategories = [
            'Roti Bluder',
            'Roti Varian Lain',
            'Roti Manis',
            'Cake / Bolu',
            'Kopi Oentoenk',
            'Fudgy Brownies',
        ];

        $actualCategories = Product::query()
            ->distinct()
            ->pluck('category')
            ->all();

        foreach ($expectedCategories as $category) {
            $this->assertContains($category, $actualCategories);
        }

        foreach (Product::query()->get() as $product) {
            $this->assertNotEmpty($product->description);
            $this->assertNotEmpty($product->composition);
            $this->assertNotEmpty($product->nutrition);
            $this->assertNotEmpty($product->storage);
            $this->assertNotEmpty($product->shelf_life);
            $this->assertNotEmpty($product->serving_suggestion);
            $this->assertSame("products/{$product->slug}.jpg", $product->image);
            $this->assertFileExists(storage_path('app/public/'.$product->image));
        }

        $adminPassword = (string) env('SEED_ADMIN_PASSWORD', 'AdminDapurUnda123!');
        $customerPassword = (string) env('SEED_CUSTOMER_PASSWORD', 'CustomerDapurUnda123!');

        foreach (['admin@dapurunda.com', 'naufalnuradli@gmail.com'] as $adminEmail) {
            $admin = User::query()->where('email', $adminEmail)->first();
            $this->assertNotNull($admin);
            $this->assertSame('admin', $admin->role);
            $this->assertTrue($admin->is_active);
            $this->assertTrue(Hash::check($adminPassword, $admin->password));
        }

        foreach ([
            'customer@dapurunda.com',
            'keizya@gmail.com',
            'fardip@gmail.com',
            'chatgptpro242@gmail.com',
        ] as $customerEmail) {
            $customer = User::query()->where('email', $customerEmail)->first();
            $this->assertNotNull($customer);
            $this->assertSame('customer', $customer->role);
            $this->assertTrue($customer->is_active);
            $this->assertTrue(Hash::check($customerPassword, $customer->password));
        }

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_database_seeder_is_idempotent_across_reruns_and_soft_deleted_products(): void
    {
        $this->seed(DatabaseSeeder::class);

        $firstProduct = Product::query()->where('slug', 'roti-nutella-bluder')->firstOrFail();
        $firstProduct->update(['stock' => 2]);

        $deletedProduct = Product::query()->where('slug', 'bluder-tanpa-isi')->firstOrFail();
        $deletedProduct->delete();

        $customer = User::query()->where('email', 'customer@dapurunda.com')->firstOrFail();
        $customPasswordHash = Hash::make('CustomPasswordChanged999!');
        $customer->forceFill(['password' => $customPasswordHash])->save();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(43, Product::withTrashed()->count());
        $this->assertSame(42, Product::query()->count());
        $this->assertSame(6, User::query()->count());

        $this->assertSame(2, $firstProduct->fresh()->stock);
        $this->assertTrue($deletedProduct->fresh()->trashed());
        $this->assertSame($customPasswordHash, $customer->fresh()->password);
    }
}
