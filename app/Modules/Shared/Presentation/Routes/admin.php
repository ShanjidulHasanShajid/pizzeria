<?php

declare(strict_types=1);

use App\Modules\Shared\Presentation\Http\Controllers\Admin\TrashController;
use Illuminate\Support\Facades\Route;

// Loaded by ModuleServiceProvider with the prefix "/admin", names starting "admin." and the
// middleware web + auth + staff. Sections that staff must NOT see add ->middleware('admin').

// The dashboard (/admin) is in Ordering: Shared may not use other modules.

// Deleted records of all modules (TrashSource).
Route::get('/trash', [TrashController::class, 'index'])->middleware('can:access-admin-sections')->name('trash.index');

// Development only. Removed in Phase 24.
if (! app()->isProduction()) {
    Route::view('/ui-kit', 'shared::dev.admin-ui-kit')->name('ui-kit');
}
