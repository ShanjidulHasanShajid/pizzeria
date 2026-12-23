<?php

declare(strict_types=1);

namespace App\Modules\Customers\Presentation\Http\Controllers\Account;

use App\Modules\Customers\Application\Queries\AddressQuery;
use App\Modules\Ordering\Application\Queries\CustomerOrderQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

/**
 * The first page of the account: the last orders and the default address.
 */
final class DashboardController
{
    private const RECENT_ORDERS = 3;

    public function __invoke(CustomerOrderQuery $orders, AddressQuery $addresses): View
    {
        $userId = (int) Auth::id();

        return view('customers::account.dashboard', [
            'orders' => $orders->table($userId, 1, self::RECENT_ORDERS)->items,
            // The default one comes first.
            'address' => $addresses->ofCustomer($userId)[0] ?? null,
        ]);
    }
}
