<?php

declare(strict_types=1);

use App\Modules\Customers\Presentation\Http\Controllers\Admin\CustomerController;
use Illuminate\Support\Facades\Route;

// Loaded with prefix "/admin", names "admin." and middleware web + auth + staff.
// The list and blocking are in the Identity module; this page also needs addresses and orders.
Route::get('/customers/{user}', [CustomerController::class, 'show'])
    ->middleware('can:manage-customers')
    ->where('user', '[0-9]+')
    ->name('customers.show');
