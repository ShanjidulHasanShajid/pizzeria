<?php

declare(strict_types=1);

use App\Modules\Ordering\Presentation\Http\Controllers\Storefront\CheckoutController;
use Illuminate\Support\Facades\Route;

// Guests may order too, so there is no "auth" here.
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
