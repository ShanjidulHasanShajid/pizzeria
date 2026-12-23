<?php

declare(strict_types=1);

namespace App\Modules\Customers\Presentation\Http\Controllers\Admin;

use App\Modules\Customers\Application\Queries\AddressQuery;
use App\Modules\Identity\Application\Queries\UserQueries;
use App\Modules\Ordering\Application\DTOs\AdminOrderFilter;
use App\Modules\Ordering\Application\Queries\AdminOrderQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One customer with addresses and orders. The route requires "manage-customers".
 */
final class CustomerController
{
    private const ORDERS_PER_PAGE = 10;

    public function __construct(
        private readonly UserQueries $users,
        private readonly AddressQuery $addresses,
        private readonly AdminOrderQuery $orders,
    ) {}

    public function show(int $user, Request $request): View
    {
        // Null for staff: this page must not show their accounts.
        $customer = $this->users->findCustomer($user) ?? abort(404);
        $page = $this->orders->table(new AdminOrderFilter(
            page: max(1, $request->integer('page', 1)),
            perPage: self::ORDERS_PER_PAGE,
            userId: $user,
        ));

        return view('customers::admin.customers.show', [
            'customer' => $customer,
            'addresses' => $this->addresses->ofCustomer($user),
            'orders' => new LengthAwarePaginator($page->items, $page->total, $page->perPage, $page->page, ['path' => $request->url()]),
        ]);
    }
}
