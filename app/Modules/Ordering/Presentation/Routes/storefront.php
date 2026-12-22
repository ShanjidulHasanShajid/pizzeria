<?php

declare(strict_types=1);

use App\Modules\Ordering\Presentation\Http\Controllers\Storefront\CheckoutController;
use App\Modules\Ordering\Presentation\Http\Controllers\Storefront\OrderTrackingController;
use Illuminate\Support\Facades\Route;

// Guests may order too, so there is no "auth" here.
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::get('/order-success', [OrderTrackingController::class, 'success'])->name('orders.success');

// The number and the phone are posted, so that they are not in the address, the history or a log.
Route::get('/track-order', [OrderTrackingController::class, 'form'])->name('orders.track');
Route::post('/track-order', [OrderTrackingController::class, 'track'])->middleware('throttle:track-order')->name('orders.track.find');
