<?php

namespace App\Support;

class ProductCatalog
{
    /**
     * @return array<int, array{
     *     slug: string,
     *     name: string,
     *     category: string,
     *     filter: string,
     *     description: string,
     *     price: string,
     *     stock: string,
     *     stock_quantity: int,
     *     image: string,
     *     composition: ?array,
     *     nutrition: ?array,
     *     storage: ?string,
     *     shelf_life: ?string,
     *     serving_suggestion: ?string
     * }>
     */
    public static function all(): array
    {
        return [
            [
                'slug' => 'fudgy-brownies',
                'name' => 'Fudgy Brownies',
                'category' => 'ROTI MANIS TRADISIONAL',
                'filter' => 'fudgy-brownies',
                'description' => 'Brownies bertekstur padat dan lembut, pas untuk menemani waktu santai atau jadi camilan manis.',
                'price' => '18.000',
                'stock' => 'Stok 12 pcs',
                'stock_quantity' => 12,
                'image' => 'fudgy-brownies.png',
                'composition' => null,
                'nutrition' => null,
                'storage' => null,
                'shelf_life' => null,
                'serving_suggestion' => null,
            ],
            [
                'slug' => 'roti-bluder-nuttela',
                'name' => 'Roti Bluder Nuttela',
                'category' => 'PASTRY & VIENNOISERIE',
                'filter' => 'roti-bluder',
                'description' => 'Roti bluder yang pas dinikmati saat sarapan atau jadi teman minum teh di sore hari.',
                'price' => '24.000',
                'stock' => 'Sisa 4 pcs',
                'stock_quantity' => 4,
                'image' => 'roti-bluder.png',
                'composition' => null,
                'nutrition' => null,
                'storage' => null,
                'shelf_life' => null,
                'serving_suggestion' => null,
            ],
            [
                'slug' => 'kopi-oentoenk',
                'name' => 'Kopi oentoenk',
                'category' => 'FAVORIT ANAK & DEWASA',
                'filter' => 'roti-varian-lain',
                'description' => 'Kopi oentoenk cocok jadi pilihan camilan untuk menemani waktu santai, sendiri maupun bersama keluarga.',
                'price' => '16.500',
                'stock' => 'Stok 10 pcs',
                'stock_quantity' => 10,
                'image' => 'kopi-oentoenk.png',
                'composition' => null,
                'nutrition' => null,
                'storage' => null,
                'shelf_life' => null,
                'serving_suggestion' => null,
            ],
            [
                'slug' => 'bolu-pandan-almond',
                'name' => 'Bolu Pandan Almond',
                'category' => 'PORSI KELUARGA',
                'filter' => 'roti-manis',
                'description' => 'Bolu Pandan Almond cocok disajikan di tengah keluarga atau jadi teman santai di rumah.',
                'price' => '22.000',
                'stock' => 'Stok 8 pcs',
                'stock_quantity' => 8,
                'image' => 'bolu-pandan-almond.png',
                'composition' => null,
                'nutrition' => null,
                'storage' => null,
                'shelf_life' => null,
                'serving_suggestion' => null,
            ],
            [
                'slug' => 'roti-sarang-lebah',
                'name' => 'Roti Sarang Lebah',
                'category' => 'FRUIT PASTRY',
                'filter' => 'roti-varian-lain',
                'description' => 'Roti Sarang Lebah dengan nama yang unik, cocok jadi camilan saat bersantai atau berkumpul.',
                'price' => '21.000',
                'stock' => 'Stok 6 pcs',
                'stock_quantity' => 6,
                'image' => 'roti-sarang-lebah.png',
                'composition' => null,
                'nutrition' => null,
                'storage' => null,
                'shelf_life' => null,
                'serving_suggestion' => null,
            ],
            [
                'slug' => 'roti-abon',
                'name' => 'Roti Abon',
                'category' => 'ROTI GURIH & DAGING',
                'filter' => 'roti-varian-lain',
                'description' => 'Roti Abon jadi pilihan gurih untuk teman makan ringan atau bekal di tengah kesibukan.',
                'price' => '19.500',
                'stock' => 'Sisa 4 pcs',
                'stock_quantity' => 4,
                'image' => 'roti-abon.png',
                'composition' => null,
                'nutrition' => null,
                'storage' => null,
                'shelf_life' => null,
                'serving_suggestion' => null,
            ],
        ];
    }

    /**
     * @return array{
     *     slug: string,
     *     name: string,
     *     category: string,
     *     filter: string,
     *     description: string,
     *     price: string,
     *     stock: string,
     *     stock_quantity: int,
     *     image: string,
     *     composition: ?array,
     *     nutrition: ?array,
     *     storage: ?string,
     *     shelf_life: ?string,
     *     serving_suggestion: ?string
     * }|null
     */
    public static function findBySlug(string $slug): ?array
    {
        foreach (self::all() as $product) {
            if ($product['slug'] === $slug) {
                return $product;
            }
        }

        return null;
    }
}
