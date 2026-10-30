<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $products = [
        [
            'name' => 'Fudgy Brownies',
            'category' => 'ROTI MANIS TRADISIONAL',
            'filter' => 'fudgy-brownies',
            'description' => 'Brownies bertekstur padat dan lembut, pas untuk menemani waktu santai atau jadi camilan manis.',
            'price' => '18.000',
            'stock' => 'Stok 12 pcs',
            'image' => 'fudgy-brownies.png',
        ],
        [
            'name' => 'Roti Bluder Nuttela',
            'category' => 'PASTRY & VIENNOISERIE',
            'filter' => 'roti-bluder',
            'description' => 'Roti bluder yang pas dinikmati saat sarapan atau jadi teman minum teh di sore hari.',
            'price' => '24.000',
            'stock' => 'Sisa 4 pcs',
            'image' => 'roti-bluder.png',
        ],
        [
            'name' => 'Kopi oentoenk',
            'category' => 'FAVORIT ANAK & DEWASA',
            'filter' => 'roti-varian-lain',
            'description' => 'Kopi oentoenk cocok jadi pilihan camilan untuk menemani waktu santai, sendiri maupun bersama keluarga.',
            'price' => '16.500',
            'stock' => 'Stok 10 pcs',
            'image' => 'kopi-oentoenk.png',
        ],
        [
            'name' => 'Bolu Pandan Almond',
            'category' => 'PORSI KELUARGA',
            'filter' => 'roti-manis',
            'description' => 'Bolu Pandan Almond cocok disajikan di tengah keluarga atau jadi teman santai di rumah.',
            'price' => '22.000',
            'stock' => 'Stok 8 pcs',
            'image' => 'bolu-pandan-almond.png',
        ],
        [
            'name' => 'Roti Sarang Lebah',
            'category' => 'FRUIT PASTRY',
            'filter' => 'roti-varian-lain',
            'description' => 'Roti Sarang Lebah dengan nama yang unik, cocok jadi camilan saat bersantai atau berkumpul.',
            'price' => '21.000',
            'stock' => 'Stok 6 pcs',
            'image' => 'roti-sarang-lebah.png',
        ],
        [
            'name' => 'Roti Abon',
            'category' => 'ROTI GURIH & DAGING',
            'filter' => 'roti-varian-lain',
            'description' => 'Roti Abon jadi pilihan gurih untuk teman makan ringan atau bekal di tengah kesibukan.',
            'price' => '19.500',
            'stock' => 'Sisa 4 pcs',
            'image' => 'roti-abon.png',
        ],
    ];

    return view('customer.home', compact('products'));
})->name('home');
