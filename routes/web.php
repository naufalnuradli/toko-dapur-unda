<?php

use App\Http\Controllers\CustomerAuthController;
use App\Http\Middleware\ThrottleCustomerLogin;
use App\Support\ProductCatalog;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('customer.home', ['products' => ProductCatalog::all()]);
})->name('home');

Route::get('/produk/{slug}', function (string $slug) {
    $product = ProductCatalog::findBySlug($slug);

    abort_if($product === null, 404);

    return view('customer.products.show', [
        'product' => $product,
        'products' => ProductCatalog::all(),
    ]);
})->name('products.show');

Route::get('/keranjang', function () {
    return view('customer.cart.index', ['products' => ProductCatalog::all()]);
})->name('cart.index');

Route::middleware('guest')->group(function () {
    Route::get('/register', [CustomerAuthController::class, 'create'])->name('register');
    Route::post('/register', [CustomerAuthController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('register.store');

    Route::get('/login', [CustomerAuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [CustomerAuthController::class, 'login'])
        ->middleware(ThrottleCustomerLogin::class)
        ->name('login.store');
});

Route::post('/logout', [CustomerAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
