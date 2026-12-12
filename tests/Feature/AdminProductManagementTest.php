<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_product_management(): void
    {
        $this->get(route('admin.products.index'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_is_forbidden_from_admin_product_management(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.products.index'))
            ->assertForbidden();
    }

    public function test_admin_sees_product_stock_summary_and_filtered_products(): void
    {
        $admin = $this->createAdmin();
        $this->createProduct([
            'name' => 'Roti Manis Tipis',
            'slug' => 'roti-manis-tipis',
            'stock' => 3,
            'category' => 'Roti Manis',
        ]);
        $this->createProduct([
            'name' => 'Roti Manis Habis',
            'slug' => 'roti-manis-habis',
            'stock' => 0,
            'category' => 'Roti Manis',
        ]);
        $this->createProduct([
            'name' => 'Pastry Tersedia',
            'slug' => 'pastry-tersedia',
            'stock' => 8,
            'category' => 'Pastry',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.index', [
                'search' => 'Tipis',
                'category' => 'Roti Manis',
                'stock_status' => 'low',
            ]))
            ->assertOk()
            ->assertSee('Manajemen Produk &amp; Ketersediaan Stok', false)
            ->assertSee('Roti Manis Tipis')
            ->assertSee('SISA MENIPIS')
            ->assertDontSee('Roti Manis Habis')
            ->assertDontSee('Pastry Tersedia')
            ->assertSee('3 <small>Produk</small>', false)
            ->assertSee('11 <small>Pcs</small>', false);
    }

    public function test_admin_can_open_product_create_and_edit_forms(): void
    {
        $admin = $this->createAdmin();
        $product = $this->createProduct();

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Tambah Varian Produk')
            ->assertSee('name="price"', false);

        $this->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Ubah Informasi Produk')
            ->assertSee('value="Roti Uji"', false);
    }

    public function test_admin_creates_product_with_unique_slug_and_optional_image(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $this->createProduct([
            'name' => 'Roti Cokelat',
            'slug' => 'roti-cokelat',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Roti Cokelat',
            'price' => '12500',
            'stock' => '6',
            'category' => 'Roti Manis',
            'image' => UploadedFile::fake()->image('roti-cokelat.jpg', 100, 100),
        ]);

        $response
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Produk berhasil ditambahkan.');

        $product = Product::query()->where('slug', 'roti-cokelat-2')->firstOrFail();
        $this->assertSame(12500, $product->price);
        $this->assertSame(6, $product->stock);
        $this->assertSame('Roti Manis', $product->category);
        $this->assertNotNull($product->image);
        Storage::disk('public')->assertExists($product->image);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Roti Cokelat')
            ->assertSee('Rp 12.500')
            ->assertSee('storage/'.$product->image, false);
    }

    public function test_admin_product_form_rejects_non_integer_price_invalid_stock_and_non_image_upload(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Produk Tidak Valid',
                'price' => '12000.50',
                'stock' => '-1',
                'category' => '',
                'image' => UploadedFile::fake()->create('payload.txt', 10, 'text/plain'),
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors(['price', 'stock', 'category', 'image']);

        $this->assertDatabaseMissing('products', ['name' => 'Produk Tidak Valid']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_updates_product_and_customer_catalog_uses_the_new_values(): void
    {
        $admin = $this->createAdmin();
        $product = $this->createProduct([
            'name' => 'Roti Lama',
            'slug' => 'roti-lama',
            'price' => 10000,
            'stock' => 2,
            'category' => 'Lama',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => 'Roti Baru',
            'price' => '17500',
            'stock' => '12',
            'category' => 'Roti Manis',
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $product->refresh();
        $this->assertSame('roti-baru', $product->slug);
        $this->assertSame(17500, $product->price);
        $this->assertSame(12, $product->stock);
        $this->assertSame('Roti Manis', $product->category);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Roti Baru')
            ->assertSee('Rp 17.500')
            ->assertSee('Stok 12 pcs');
    }

    public function test_admin_deletes_product_and_its_uploaded_image(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $imagePath = UploadedFile::fake()->image('roti.png')->store('products', 'public');
        $product = $this->createProduct(['image' => $imagePath]);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_admin_product_names_are_escaped_in_the_management_table(): void
    {
        $admin = $this->createAdmin();
        $this->createProduct([
            'name' => '<script>alert(1)</script>',
            'slug' => 'unsafe-name',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_admin_can_create_product_with_new_category_option(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Nastar Keju Premium',
                'price' => '45000',
                'stock' => '12',
                'category' => '__new__',
                'new_category' => 'Kue Kering',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Produk berhasil ditambahkan.');

        $this->assertDatabaseHas('products', [
            'name' => 'Nastar Keju Premium',
            'category' => 'Kue Kering',
            'price' => 45000,
            'stock' => 12,
        ]);
    }

    public function test_admin_cannot_submit_new_category_option_with_empty_new_category_name(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Kue Tanpa Kategori',
                'price' => '25000',
                'stock' => '5',
                'category' => '__new__',
                'new_category' => '   ',
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors(['new_category']);

        $this->assertDatabaseMissing('products', ['name' => 'Kue Tanpa Kategori']);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createProduct(array $attributes = []): Product
    {
        return Product::query()->create(array_merge([
            'name' => 'Roti Uji',
            'slug' => 'roti-uji',
            'price' => 10000,
            'stock' => 10,
            'category' => 'Lainnya',
        ], $attributes));
    }
}
