<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Livewire\Admin;

use App\Modules\Ordering\Application\Queries\AdminOrderQuery;
use App\Modules\Ordering\Presentation\Support\CheckoutLabels;
use App\Modules\Ordering\Presentation\Support\OrderListFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The tabs and the table of the orders page. It is a component only so that it can load itself again
 * every 15 seconds. The filters are in the address of the page, and tabs and page links are normal links.
 */
final class OrderList extends Component
{
    /** @var array<string, string> the filters from the address */
    #[Locked]
    public array $query = [];

    #[Locked]
    public int $page = 1;

    private AdminOrderQuery $orders;

    /** Runs on every request, also when polling: the middleware of the page does not protect /livewire/update. */
    public function boot(AdminOrderQuery $orders): void
    {
        abort_unless(Gate::allows('manage-orders'), 403);

        $this->orders = $orders;
    }

    public function render(CheckoutLabels $labels): View
    {
        $filter = OrderListFilter::fromQuery($this->query, $this->page);
        $page = $this->orders->table($filter);
        $counts = $this->orders->countByStatus($filter);

        return view('ordering::livewire.admin.order-list', [
            'orders' => new LengthAwarePaginator($page->items, $page->total, $page->perPage, $page->page, [
                'path' => route('admin.orders.index'),
                'query' => $this->query,
            ]),
            'tabs' => OrderListFilter::tabs($counts),
            'currentTab' => $filter->status === null ? OrderListFilter::ALL : $filter->status->value,
            'labels' => $labels,
        ]);
    }
}
