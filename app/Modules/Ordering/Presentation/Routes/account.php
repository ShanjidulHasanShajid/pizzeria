<?php

declare(strict_types=1);

use App\Modules\Ordering\Presentation\Http\Controllers\Account\OrderController;
use Illuminate\Support\Facades\Route;

// Loaded with prefix "/account", names "account." and middleware web + auth.
Route::prefix('orders')
    ->name('orders.')
    ->where(['order' => '[A-Za-z0-9-]+'])
    ->controller(OrderController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{order}', 'show')->name('show');
        Route::post('/{order}/reorder', 'reorder')->name('reorder');
    });
