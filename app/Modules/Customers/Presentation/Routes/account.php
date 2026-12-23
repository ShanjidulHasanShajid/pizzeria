<?php

declare(strict_types=1);

use App\Modules\Customers\Presentation\Http\Controllers\Account\AddressController;
use App\Modules\Customers\Presentation\Http\Controllers\Account\DashboardController;
use Illuminate\Support\Facades\Route;

// Loaded with prefix "/account", names "account." and middleware web + auth.
// The orders are in the Ordering module, the profile is in the Identity module.
Route::get('/', DashboardController::class)->name('dashboard');

Route::prefix('addresses')
    ->name('addresses.')
    ->where(['address' => '[0-9]+'])
    ->controller(AddressController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{address}/edit', 'edit')->name('edit');
        Route::put('/{address}', 'update')->name('update');
        Route::patch('/{address}/default', 'makeDefault')->name('default');
        Route::delete('/{address}', 'destroy')->name('destroy');
    });

// Placeholder: Phase 16 (custom pizza builder) shows the saved pizzas here.
Route::view('/pizzas', 'customers::account.pizzas')->name('pizzas.index');
