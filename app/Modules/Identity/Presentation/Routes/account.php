<?php

declare(strict_types=1);

use App\Modules\Identity\Presentation\Http\Controllers\Account\ProfileController;
use Illuminate\Support\Facades\Route;

// Loaded with prefix "/account", names "account." and middleware web + auth.
// The first page and the addresses are in the Customers module.
Route::prefix('profile')
    ->name('profile.')
    ->controller(ProfileController::class)
    ->group(function (): void {
        Route::get('/', 'edit')->name('edit');

        // These ask for the password, so nobody may try many of them.
        Route::middleware('throttle:account-password')->group(function (): void {
            Route::put('/', 'update')->name('update');
            Route::put('/password', 'changePassword')->name('password');
            Route::delete('/', 'destroy')->name('destroy');
        });
    });
