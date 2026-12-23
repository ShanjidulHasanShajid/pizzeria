<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Queries;

use App\Modules\Ordering\Application\DTOs\BestSeller;
use App\Modules\Ordering\Application\DTOs\DaySales;
use DateTimeImmutable;

/**
 * What was sold. An order counts on the day it was placed; cancelled orders never count.
 */
interface SalesQuery
{
    /**
     * One row for each day, also for days without an order. Oldest first.
     *
     * @param  DateTimeImmutable  $lastDay  included
     * @return list<DaySales>
     */
    public function perDay(DateTimeImmutable $lastDay, int $days): array;

    /**
     * The most sold products by pieces, under the name they had when they were ordered.
     *
     * @param  DateTimeImmutable  $lastDay  included
     * @return list<BestSeller>
     */
    public function bestSellers(DateTimeImmutable $lastDay, int $days, int $limit = 5): array;
}
