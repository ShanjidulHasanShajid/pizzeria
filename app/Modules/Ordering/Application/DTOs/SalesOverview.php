<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

/**
 * The part of the dashboard that only admins see.
 */
final readonly class SalesOverview
{
    /**
     * @param  list<DaySales>  $week  the last 7 days, today is the last one
     * @param  list<BestSeller>  $bestSellersWeek
     * @param  list<BestSeller>  $bestSellersMonth
     */
    public function __construct(
        public DaySales $today,
        public array $week,
        public array $bestSellersWeek,
        public array $bestSellersMonth,
    ) {}
}
