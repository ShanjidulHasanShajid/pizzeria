<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Queries;

use App\Modules\Ordering\Application\DTOs\AdminOrderDetail;
use App\Modules\Ordering\Application\DTOs\AdminOrderFilter;
use App\Modules\Ordering\Application\DTOs\AdminOrderPage;
use App\Modules\Ordering\Application\DTOs\KitchenTicket;
use App\Modules\Ordering\Application\DTOs\NewOrders;

/**
 * The orders for the staff.
 */
interface AdminOrderQuery
{
    /** One page, newest first. */
    public function table(AdminOrderFilter $filter): AdminOrderPage;

    /**
     * How many orders each tab has. All other filters count, the status of the filter does not.
     *
     * @return array<string, int> status value => number; every status is there
     */
    public function countByStatus(AdminOrderFilter $filter): array;

    public function order(int $id): ?AdminOrderDetail;

    public function kitchenTicket(int $orderId): ?KitchenTicket;

    public function newOrders(): NewOrders;
}
