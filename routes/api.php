<?php

use App\Http\Controllers\MidtransNotificationController;
use Illuminate\Support\Facades\Route;

Route::post('/midtrans/notification', MidtransNotificationController::class)
    ->middleware('throttle:120,1')
    ->name('midtrans.notification');
