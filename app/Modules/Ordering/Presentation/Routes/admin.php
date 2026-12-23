<?php

declare(strict_types=1);

use App\Modules\Ordering\Presentation\Http\Controllers\Admin\DashboardController;
use App\Modules\Ordering\Presentation\Http\Controllers\Admin\DeliveryZoneController;
use App\Modules\Ordering\Presentation\Http\Controllers\Admin\OrderController;
use Illuminate\Support\Facades\Route;

// Loaded with prefix "/admin", names "admin." and middleware web + auth + staff (ModuleServiceProvider).

// The first page of the admin area, for everybody who may open it.
Route::get('/', DashboardController::class)->name('dashboard');

Route::middleware('can:manage-sales')
    ->prefix('delivery-zones')
    ->name('delivery-zones.')
    ->where(['zone' => '[0-9]+'])
    ->controller(DeliveryZoneController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/reorder', 'reorder')->name('reorder');
        Route::get('/{zone}/edit', 'edit')->name('edit');
        Route::put('/{zone}', 'update')->name('update');
        Route::patch('/{zone}/toggle', 'toggle')->name('toggle');
        Route::delete('/{zone}', 'destroy')->name('destroy');
        Route::post('/{zone}/restore', 'restore')->name('restore');
        Route::delete('/{zone}/force', 'forceDestroy')->middleware('can:force-delete')->name('force-destroy');
    });

// Staff too: orders are their work.
Route::middleware('can:manage-orders')
    ->prefix('orders')
    ->name('orders.')
    ->where(['order' => '[0-9]+'])
    ->controller(OrderController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{order}', 'show')->name('show');
        Route::patch('/{order}/status', 'changeStatus')->name('change-status');
        Route::patch('/{order}/cancel', 'cancel')->name('cancel');
        Route::get('/{order}/kitchen-ticket', 'kitchenTicket')->name('kitchen-ticket');
        Route::get('/{order}/invoice', 'invoice')->name('invoice');
    });
