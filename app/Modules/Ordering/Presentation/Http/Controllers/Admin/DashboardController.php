<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Http\Controllers\Admin;

use App\Modules\Ordering\Application\UseCases\Dashboard\ShowDashboard;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * The first page of the admin area. It lives in Ordering, because nearly everything on it is about orders.
 * Staff see the orders, but no sales (gate "view-sales").
 */
final class DashboardController
{
    public function __invoke(ShowDashboard $showDashboard): View
    {
        return view('ordering::admin.dashboard', ['dashboard' => $showDashboard->handle(Gate::allows('view-sales'))]);
    }
}
