<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Queries;

use App\Modules\Ordering\Application\DTOs\CustomerOrderInput;
use App\Modules\Ordering\Application\DTOs\CustomerOrderPage;
use App\Modules\Ordering\Application\DTOs\TrackedOrder;

/**
 * The orders of one customer. There is no way to ask without saying whose.
 */
interface CustomerOrderQuery
{
    /** One page, newest first. */
    public function table(int $userId, int $page = 1, int $perPage = 10): CustomerOrderPage;

    /** Null for a wrong number and for an order of somebody else alike. */
    public function order(CustomerOrderInput $input): ?TrackedOrder;
}
