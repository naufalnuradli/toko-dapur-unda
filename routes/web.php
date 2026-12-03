<?php

use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerNotificationController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\CustomerProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Middleware\ThrottleCustomerLogin;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', HomeController::class)->name('home');

Route::get('/produk/{slug}', function (string $slug) {
    $product = Product::query()->where('slug', $slug)->firstOrFail();

    return view('customer.products.show', [
        'product' => $product,
        'products' => Product::all(),
    ]);
})->name('products.show');

Route::get('/keranjang', function () {
    return view('customer.cart.index', ['products' => Product::all()]);
})->name('cart.index');

Route::get('/checkout', function (Request $request) {
    $order = null;
    $orderId = $request->query('order');

    if ($orderId !== null) {
        abort_unless(is_string($orderId) && ctype_digit($orderId), 404);

        $order = Order::query()
            ->with('items')
            ->where('user_id', $request->user()->id)
            ->findOrFail((int) $orderId);
    }

    return view('customer.checkout', [
        'order' => $order,
        'products' => Product::all(),
        'customer' => $request->user(),
    ]);
})->middleware('auth')->name('checkout.show');

Route::post('/checkout', [OrderController::class, 'store'])
    ->middleware('auth')
    ->name('checkout.store');

Route::middleware('auth')->group(function () {
    Route::get('/pesanan', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}/struk', [CustomerOrderController::class, 'downloadReceipt'])->name('orders.receipt');
    Route::put('/pesanan/{order}/ulasan', [CustomerOrderController::class, 'storeReview'])->name('orders.reviews.store');

    Route::get('/notifikasi', [CustomerNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/read-all', [CustomerNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifikasi/{notification}/read', [CustomerNotificationController::class, 'markAsRead'])->name('notifications.read');
});

Route::middleware(['auth', 'customer'])->group(function () {
    Route::get('/profil', [CustomerProfileController::class, 'edit'])->name('customer.profile.edit');
    Route::put('/profil', [CustomerProfileController::class, 'updateProfile'])->name('customer.profile.update');
    Route::put('/profil/password', [CustomerProfileController::class, 'updatePassword'])->name('customer.profile.password');
});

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

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
        Route::post('orders/{order}/cash-payment', [AdminOrderController::class, 'confirmCashPayment'])
            ->name('orders.cash-payment');
        Route::resource('products', AdminProductController::class)->except('show');

        Route::prefix('notifications')
            ->name('notifications.')
            ->group(function () {
                Route::get('/', [AdminNotificationController::class, 'index'])->name('index');
                Route::post('/read-all', [AdminNotificationController::class, 'markAllAsRead'])->name('read-all');
                Route::post('/{notification}/read', [AdminNotificationController::class, 'markAsRead'])->name('read');
            });
    });
