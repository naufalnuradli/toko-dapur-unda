<?php

use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\XenditCallbackController;
use Illuminate\Support\Facades\Route;

Route::post('/midtrans/notification', MidtransNotificationController::class)
    ->middleware('throttle:120,1')
    ->name('midtrans.notification');

Route::post('/xendit/callback', XenditCallbackController::class)
    ->middleware('throttle:120,1')
    ->name('xendit.callback');
