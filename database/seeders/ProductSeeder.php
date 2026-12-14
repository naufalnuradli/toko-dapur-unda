<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed all 43 Dapur Unda products idempotently with categories and image paths.
     */
    public function run(): void
    {
        foreach ($this->products() as $item) {
            $product = Product::withTrashed()->firstOrNew(['slug' => $item['slug']]);

            if (! $product->exists) {
                $product->fill([
                    'name' => $item['name'],
                    'slug' => $item['slug'],
                    'price' => $item['price'],
                    'stock' => $item['stock'],
                    'category' => $item['category'],
                    'image' => $item['image'],
                ]);
                $product->save();

                continue;
            }

            $dirty = false;

            if (! filled($product->image)) {
                $product->image = $item['image'];
                $dirty = true;
            }

            if (! filled($product->category) || $product->category === 'Lainnya') {
                $product->category = $item['category'];
                $dirty = true;
            }

            if ($dirty) {
                $product->save();
            }
        }
    }

    /**
     * @return list<array{name: string, slug: string, price: int, stock: int, category: string, image: string}>
     */
    private function products(): array
    {
        return [
            ['name' => 'Roti Nutella Bluder', 'slug' => 'roti-nutella-bluder', 'price' => 12000, 'stock' => 9, 'category' => 'Roti Bluder', 'image' => 'products/roti-nutella-bluder.jpg'],
            ['name' => 'Blueberry Cheese', 'slug' => 'blueberry-cheese', 'price' => 9000, 'stock' => 14, 'category' => 'Roti Varian Lain', 'image' => 'products/blueberry-cheese.jpg'],
            ['name' => 'Bluder Tanpa Isi', 'slug' => 'bluder-tanpa-isi', 'price' => 8000, 'stock' => 11, 'category' => 'Roti Bluder', 'image' => 'products/bluder-tanpa-isi.jpg'],
            ['name' => 'Keju Bluder', 'slug' => 'keju-bluder', 'price' => 8500, 'stock' => 9, 'category' => 'Roti Bluder', 'image' => 'products/keju-bluder.jpg'],
            ['name' => 'Bluberry Bluder', 'slug' => 'bluberry-bluder', 'price' => 8500, 'stock' => 8, 'category' => 'Roti Bluder', 'image' => 'products/bluberry-bluder.jpg'],
            ['name' => 'Choco Crunchy Bluder', 'slug' => 'choco-crunchy-bluder', 'price' => 9500, 'stock' => 9, 'category' => 'Roti Bluder', 'image' => 'products/choco-crunchy-bluder.jpg'],
            ['name' => 'Tiramisu Bluder', 'slug' => 'tiramisu-bluder', 'price' => 9500, 'stock' => 10, 'category' => 'Roti Bluder', 'image' => 'products/tiramisu-bluder.jpg'],
            ['name' => 'Roti Abon', 'slug' => 'roti-abon', 'price' => 8500, 'stock' => 14, 'category' => 'Roti Varian Lain', 'image' => 'products/roti-abon.jpg'],
            ['name' => 'Roti Pizza', 'slug' => 'roti-pizza', 'price' => 8500, 'stock' => 15, 'category' => 'Roti Varian Lain', 'image' => 'products/roti-pizza.jpg'],
            ['name' => 'Roti Sosis', 'slug' => 'roti-sosis', 'price' => 8500, 'stock' => 15, 'category' => 'Roti Varian Lain', 'image' => 'products/roti-sosis.jpg'],
            ['name' => 'Keju Moza', 'slug' => 'keju-moza', 'price' => 9000, 'stock' => 15, 'category' => 'Roti Varian Lain', 'image' => 'products/keju-moza.jpg'],
            ['name' => 'Roti Sisir Butterclasic', 'slug' => 'roti-sisir-butterclasic', 'price' => 8000, 'stock' => 15, 'category' => 'Roti Varian Lain', 'image' => 'products/roti-sisir-butterclasic.jpg'],
            ['name' => 'Roti Sarang Lebah', 'slug' => 'roti-sarang-lebah', 'price' => 30000, 'stock' => 10, 'category' => 'Roti Varian Lain', 'image' => 'products/roti-sarang-lebah.jpg'],
            ['name' => 'Roti Sobek', 'slug' => 'roti-sobek', 'price' => 25000, 'stock' => 10, 'category' => 'Roti Varian Lain', 'image' => 'products/roti-sobek.jpg'],
            ['name' => 'Roti Manis Strawberry', 'slug' => 'roti-manis-strawberry', 'price' => 7500, 'stock' => 15, 'category' => 'Roti Manis', 'image' => 'products/roti-manis-strawberry.jpg'],
            ['name' => 'Roti Manis Nanas', 'slug' => 'roti-manis-nanas', 'price' => 7500, 'stock' => 15, 'category' => 'Roti Manis', 'image' => 'products/roti-manis-nanas.jpg'],
            ['name' => 'Roti Manis Kelapa', 'slug' => 'roti-manis-kelapa', 'price' => 7500, 'stock' => 15, 'category' => 'Roti Manis', 'image' => 'products/roti-manis-kelapa.jpg'],
            ['name' => 'Roti Manis Selai Kacang', 'slug' => 'roti-manis-selai-kacang', 'price' => 7500, 'stock' => 15, 'category' => 'Roti Manis', 'image' => 'products/roti-manis-selai-kacang.jpg'],
            ['name' => 'Roti Manis Coklat', 'slug' => 'roti-manis-coklat', 'price' => 8000, 'stock' => 15, 'category' => 'Roti Manis', 'image' => 'products/roti-manis-coklat.jpg'],
            ['name' => 'Roti Manis Coklat Kacang', 'slug' => 'roti-manis-coklat-kacang', 'price' => 8000, 'stock' => 15, 'category' => 'Roti Manis', 'image' => 'products/roti-manis-coklat-kacang.jpg'],
            ['name' => 'Roti Manis Piscok', 'slug' => 'roti-manis-piscok', 'price' => 8000, 'stock' => 15, 'category' => 'Roti Manis', 'image' => 'products/roti-manis-piscok.jpg'],
            ['name' => 'Marmer Jadul Besar', 'slug' => 'marmer-jadul-besar', 'price' => 55000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/marmer-jadul-besar.jpg'],
            ['name' => 'Marmer Jadul Kecil', 'slug' => 'marmer-jadul-kecil', 'price' => 30000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/marmer-jadul-kecil.jpg'],
            ['name' => 'Bolu Kopi Besar', 'slug' => 'bolu-kopi-besar', 'price' => 60000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/bolu-kopi-besar.jpg'],
            ['name' => 'Bolu Kopi Kecil', 'slug' => 'bolu-kopi-kecil', 'price' => 32000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/bolu-kopi-kecil.jpg'],
            ['name' => 'Bolu Pandan Almond Besar', 'slug' => 'bolu-pandan-almond-besar', 'price' => 60000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/bolu-pandan-almond-besar.jpg'],
            ['name' => 'Bolu Pandan Almond Kecil', 'slug' => 'bolu-pandan-almond-kecil', 'price' => 32000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/bolu-pandan-almond-kecil.jpg'],
            ['name' => 'Bolu Keju Almond Besar', 'slug' => 'bolu-keju-almond-besar', 'price' => 60000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/bolu-keju-almond-besar.jpg'],
            ['name' => 'Bolu Keju Almond Kecil', 'slug' => 'bolu-keju-almond-kecil', 'price' => 32000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/bolu-keju-almond-kecil.jpg'],
            ['name' => 'Bolu Pisang Besar', 'slug' => 'bolu-pisang-besar', 'price' => 55000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/bolu-pisang-besar.jpg'],
            ['name' => 'Bolu Pisang Kecil', 'slug' => 'bolu-pisang-kecil', 'price' => 30000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/bolu-pisang-kecil.jpg'],
            ['name' => 'Bolu Gulung Coklat Besar', 'slug' => 'bolu-gulung-coklat-besar', 'price' => 35000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/bolu-gulung-coklat-besar.jpg'],
            ['name' => 'Bolu Gulung Coklat Kecil', 'slug' => 'bolu-gulung-coklat-kecil', 'price' => 25000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/bolu-gulung-coklat-kecil.jpg'],
            ['name' => 'Bolu Gulung Nanas Besar', 'slug' => 'bolu-gulung-nanas-besar', 'price' => 35000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/bolu-gulung-nanas-besar.jpg'],
            ['name' => 'Bolu Gulung Nanas Kecil', 'slug' => 'bolu-gulung-nanas-kecil', 'price' => 25000, 'stock' => 10, 'category' => 'Cake / Bolu', 'image' => 'products/bolu-gulung-nanas-kecil.jpg'],
            ['name' => 'Kopi Oentoenk Aren 1 LT', 'slug' => 'kopi-oentoenk-aren-1-lt', 'price' => 75000, 'stock' => 15, 'category' => 'Kopi Oentoenk', 'image' => 'products/kopi-oentoenk-aren-1-lt.jpg'],
            ['name' => 'Kopi Oentoenk Aren 250ML', 'slug' => 'kopi-oentoenk-aren-250ml', 'price' => 20000, 'stock' => 15, 'category' => 'Kopi Oentoenk', 'image' => 'products/kopi-oentoenk-aren-250ml.jpg'],
            ['name' => 'Kopi Oentoenk Caramel Latte 1 LT', 'slug' => 'kopi-oentoenk-caramel-latte-1-lt', 'price' => 80000, 'stock' => 15, 'category' => 'Kopi Oentoenk', 'image' => 'products/kopi-oentoenk-caramel-latte-1-lt.jpg'],
            ['name' => 'Kopi Oentoenk Caramel Latte 250ML', 'slug' => 'kopi-oentoenk-caramel-latte-250ml', 'price' => 22000, 'stock' => 15, 'category' => 'Kopi Oentoenk', 'image' => 'products/kopi-oentoenk-caramel-latte-250ml.jpg'],
            ['name' => 'Kopi Oentoenk Butterscoth 1 LT', 'slug' => 'kopi-oentoenk-butterscoth-1-lt', 'price' => 80000, 'stock' => 15, 'category' => 'Kopi Oentoenk', 'image' => 'products/kopi-oentoenk-butterscoth-1-lt.jpg'],
            ['name' => 'Kopi Oentoenk Butterscoth 250ML', 'slug' => 'kopi-oentoenk-butterscoth-250ml', 'price' => 22000, 'stock' => 15, 'category' => 'Kopi Oentoenk', 'image' => 'products/kopi-oentoenk-butterscoth-250ml.jpg'],
            ['name' => 'Browkat 20x20', 'slug' => 'browkat-20x20', 'price' => 100000, 'stock' => 10, 'category' => 'Fudgy Brownies', 'image' => 'products/browkat-20x20.jpg'],
            ['name' => "Brownies Bite's", 'slug' => 'brownies-bites', 'price' => 17000, 'stock' => 15, 'category' => 'Fudgy Brownies', 'image' => 'products/brownies-bites.jpg'],
        ];
    }
}
