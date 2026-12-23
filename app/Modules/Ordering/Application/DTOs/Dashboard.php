<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

/**
 * Everything on the first page of the admin area.
 */
final readonly class Dashboard
{
    /**
     * @param  int  $ordersToday  without the cancelled ones
     * @param  array<string, int>  $ordersByStatus  status value => number, of any day
     * @param  list<string>  $soldOutProducts
     * @param  list<string>  $soldOutOptions
     * @param  ?SalesOverview  $sales  null for somebody who may not see it
     */
    public function __construct(
        public int $ordersToday,
        public array $ordersByStatus,
        public array $soldOutProducts,
        public array $soldOutOptions,
        public ?SalesOverview $sales,
    ) {}
}
