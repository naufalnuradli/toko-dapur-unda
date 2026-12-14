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
            ->assertSee('Tersedia (12 pcs)');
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

    public function test_admin_can_create_product_with_all_six_detail_fields_and_customer_detail_displays_them(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Bluder Keju Spesial',
                'price' => '25000',
                'stock' => '8',
                'category' => 'Roti Bluder',
                'description' => 'Roti bluder lembut dengan keju gurih.',
                'composition' => "Tepung terigu protein tinggi\nMentega\nKeju cheddar",
                'nutrition' => "Takaran saji: 1 buah (±85 g)\nEstimasi energi: ±260 kkal",
                'storage' => 'Simpan dalam wadah kedap udara di suhu ruang.',
                'shelf_life' => '2–3 hari pada suhu ruang',
                'serving_suggestion' => 'Nikmati langsung selagi hangat.',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Produk berhasil ditambahkan.');

        $product = Product::query()->where('slug', 'bluder-keju-spesial')->firstOrFail();
        $this->assertSame('Roti bluder lembut dengan keju gurih.', $product->description);
        $this->assertSame(['Tepung terigu protein tinggi', 'Mentega', 'Keju cheddar'], $product->composition);
        $this->assertSame([
            'Takaran saji' => '1 buah (±85 g)',
            'Estimasi energi' => '±260 kkal',
        ], $product->nutrition);
        $this->assertSame('Simpan dalam wadah kedap udara di suhu ruang.', $product->storage);
        $this->assertSame('2–3 hari pada suhu ruang', $product->shelf_life);
        $this->assertSame('Nikmati langsung selagi hangat.', $product->serving_suggestion);

        $this->get(route('products.show', ['slug' => $product->slug]))
            ->assertOk()
            ->assertSee('Roti bluder lembut dengan keju gurih.')
            ->assertSee('Tepung terigu protein tinggi')
            ->assertSee('Keju cheddar')
            ->assertSee('Takaran saji')
            ->assertSee('1 buah (±85 g)')
            ->assertSee('Simpan dalam wadah kedap udara di suhu ruang.')
            ->assertSee('2–3 hari pada suhu ruang')
            ->assertSee('Nikmati langsung selagi hangat.');
    }

    public function test_admin_can_create_product_with_blank_detail_fields_stored_as_null(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Roti Polos',
                'price' => '10000',
                'stock' => '5',
                'category' => 'Roti Manis',
                'description' => '   ',
                'composition' => '',
                'nutrition' => "\n",
                'storage' => '',
                'shelf_life' => '',
                'serving_suggestion' => '',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Produk berhasil ditambahkan.');

        $product = Product::query()->where('slug', 'roti-polos')->firstOrFail();
        $this->assertNull($product->description);
        $this->assertNull($product->composition);
        $this->assertNull($product->nutrition);
        $this->assertNull($product->storage);
        $this->assertNull($product->shelf_life);
        $this->assertNull($product->serving_suggestion);
    }

    public function test_admin_edit_form_prefills_detail_fields_and_updates_them(): void
    {
        $admin = $this->createAdmin();
        $product = $this->createProduct([
            'name' => 'Bluder Nutella',
            'slug' => 'bluder-nutella',
            'description' => 'Deskripsi awal',
            'composition' => ['Tepung terigu', 'Nutella'],
            'nutrition' => ['Takaran saji' => '1 buah', 'Protein' => '7 g'],
            'storage' => 'Suhu ruang',
            'shelf_life' => '3 hari',
            'serving_suggestion' => 'Sajikan hangat',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Deskripsi awal')
            ->assertSee("Tepung terigu\nNutella")
            ->assertSee("Takaran saji: 1 buah\nProtein: 7 g")
            ->assertSee('Suhu ruang')
            ->assertSee('3 hari')
            ->assertSee('Sajikan hangat');

        $this->put(route('admin.products.update', $product), [
            'name' => 'Bluder Nutella',
            'price' => '22000',
            'stock' => '9',
            'category' => 'Roti Bluder',
            'description' => 'Deskripsi diperbarui',
            'composition' => "Tepung terigu\nNutella\nMentega",
            'nutrition' => "Takaran saji: 1 buah (±90 g)\nProtein: 8 g",
            'storage' => 'Wadah kedap udara',
            'shelf_life' => '2 hari',
            'serving_suggestion' => 'Hangatkan 2 menit',
        ])->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('Deskripsi diperbarui', $product->description);
        $this->assertSame(['Tepung terigu', 'Nutella', 'Mentega'], $product->composition);
        $this->assertSame(['Takaran saji' => '1 buah (±90 g)', 'Protein' => '8 g'], $product->nutrition);
        $this->assertSame('Wadah kedap udara', $product->storage);
        $this->assertSame('2 hari', $product->shelf_life);
        $this->assertSame('Hangatkan 2 menit', $product->serving_suggestion);

        $this->get(route('products.show', ['slug' => $product->slug]))
            ->assertOk()
            ->assertSee('Deskripsi diperbarui')
            ->assertSee('Mentega')
            ->assertSee('1 buah (±90 g)')
            ->assertSee('Wadah kedap udara')
            ->assertSee('2 hari')
            ->assertSee('Hangatkan 2 menit');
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
