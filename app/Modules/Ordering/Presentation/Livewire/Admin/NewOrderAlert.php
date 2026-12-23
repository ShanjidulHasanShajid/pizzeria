<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Livewire\Admin;

use App\Modules\Ordering\Application\Queries\AdminOrderQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "2 new orders" in the top bar of every admin page. It asks again every 15 seconds; the sound and
 * the number in the sidebar are in resources/js/new-order-alert.js.
 */
final class NewOrderAlert extends Component
{
    #[Locked]
    public int $pending = 0;

    #[Locked]
    public int $latestId = 0;

    private AdminOrderQuery $orders;

    /** Runs on every request, also when polling: the middleware of the page does not protect /livewire/update. */
    public function boot(AdminOrderQuery $orders): void
    {
        abort_unless(Gate::allows('manage-orders'), 403);

        $this->orders = $orders;
    }

    public function render(): View
    {
        $newOrders = $this->orders->newOrders();
        $this->pending = $newOrders->pending;
        $this->latestId = $newOrders->latestId;

        return view('ordering::livewire.admin.new-order-alert');
    }
}
