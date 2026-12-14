<?php

use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerNotificationController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\CustomerProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Middleware\BlockAdminCheckout;
use App\Http\Middleware\ThrottleCustomerLogin;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('/midtrans/notification', MidtransNotificationController::class)
    ->middleware('throttle:120,1')
    ->name('midtrans.notification.web');

Route::get('/produk/{slug}', function (string $slug) {
    $product = Product::query()->where('slug', $slug)->firstOrFail();

    return view('customer.products.show', [
        'product' => $product,
        'products' => Product::all(),
    ]);
})->name('products.show');

Route::middleware(['auth', BlockAdminCheckout::class])->group(function () {
    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang/tambah', [CartController::class, 'store'])->name('cart.add');
    Route::patch('/keranjang/item', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/item', [CartController::class, 'destroy'])->name('cart.destroy');
});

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

    $activeCustomerOrder = $order === null ? Order::activeForUser($request->user()->id) : null;

    if ($activeCustomerOrder !== null) {
        $orderCode = $activeCustomerOrder->orderCode();
        $orderUrl = route('orders.show', $activeCustomerOrder);
        $message = 'Anda masih memiliki pesanan aktif yang sedang diproses. Selesaikan pesanan tersebut terlebih dahulu sebelum membuat pesanan baru.';

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'code' => 'ACTIVE_ORDER_EXISTS',
                'message' => $message,
                'order_code' => $orderCode,
                'order_url' => $orderUrl,
                'active_order_id' => $activeCustomerOrder->id,
                'active_order_code' => $orderCode,
                'active_order_url' => $orderUrl,
            ], 422);
        }

        $previousUrl = url()->previous();
        $fallbackUrl = route('home');
        $redirectTarget = ($previousUrl !== '' && $previousUrl !== $request->fullUrl())
            ? $previousUrl
            : $fallbackUrl;

        return redirect()->to($redirectTarget)->with('active_order_modal', [
            'order_code' => $orderCode,
            'order_url' => $orderUrl,
        ]);
    }

    return view('customer.checkout', [
        'order' => $order,
        'products' => Product::all(),
        'customer' => $request->user(),
        'activeCustomerOrder' => null,
    ]);
})->middleware(['auth', BlockAdminCheckout::class])->name('checkout.show');

Route::post('/checkout', [OrderController::class, 'store'])
    ->middleware(['auth', BlockAdminCheckout::class])
    ->name('checkout.store');

Route::middleware('auth')->group(function () {
    Route::get('/pesanan', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}/qris', [CustomerOrderController::class, 'showQris'])->name('customer.orders.qris');
    Route::get('/pesanan/{order}/va', [CustomerOrderController::class, 'showVa'])->name('customer.orders.va');
    Route::get('/pesanan/{order}/payment-status', [CustomerOrderController::class, 'paymentStatus'])->name('customer.orders.payment-status');
    Route::get('/pesanan/{order}/status-realtime', [CustomerOrderController::class, 'realtimeStatus'])
        ->name('customer.orders.status-realtime');
    Route::get('/pesanan/{order}/struk', [CustomerOrderController::class, 'downloadReceipt'])->name('orders.receipt');
    Route::put('/pesanan/{order}/ulasan', [CustomerOrderController::class, 'storeReview'])->name('orders.reviews.store');

    Route::get('/notifikasi', [CustomerNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/read-all', [CustomerNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifikasi/{notification}/read', [CustomerNotificationController::class, 'markAsRead'])->name('notifications.read');
});

Route::middleware(['auth', 'customer'])->group(function () {
    Route::get('/pesanan/{order}/download-qr', [CustomerOrderController::class, 'downloadQr'])->name('orders.download-qr');
    Route::get('/pesanan/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    Route::get('/profil', [CustomerProfileController::class, 'edit'])->name('customer.profile.edit');
    Route::put('/profil', [CustomerProfileController::class, 'updateProfile'])->name('customer.profile.update');
    Route::patch('/profil/avatar', [CustomerProfileController::class, 'updateAvatar'])->name('customer.profile.avatar');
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

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.update');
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

        Route::get('customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{user}', [AdminCustomerController::class, 'show'])->name('customers.show');
        Route::put('customers/{user}', [AdminCustomerController::class, 'update'])->name('customers.update');
        Route::patch('customers/{user}/toggle-status', [AdminCustomerController::class, 'toggleStatus'])->name('customers.toggle-status');
        Route::patch('customers/{user}/reset-password', [AdminCustomerController::class, 'resetPassword'])->name('customers.reset-password');

        Route::get('reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export/pdf', [AdminReportController::class, 'exportPdf'])->name('reports.export.pdf');
        Route::get('reports/export/excel', [AdminReportController::class, 'exportExcel'])->name('reports.export.excel');
        Route::get('reports/export/csv', [AdminReportController::class, 'exportCsv'])->name('reports.export.csv');

        Route::get('profil', [AdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profil', [AdminProfileController::class, 'update'])->name('profile.update');
        Route::put('profil/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');

        Route::prefix('notifications')
            ->name('notifications.')
            ->group(function () {
                Route::get('/', [AdminNotificationController::class, 'index'])->name('index');
                Route::post('/read-all', [AdminNotificationController::class, 'markAllAsRead'])->name('read-all');
                Route::post('/{notification}/read', [AdminNotificationController::class, 'markAsRead'])->name('read');
            });
    });
