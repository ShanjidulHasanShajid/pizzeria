<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\UseCases\Dashboard;

use App\Modules\Ordering\Application\DTOs\AdminOrderFilter;
use App\Modules\Ordering\Application\DTOs\Dashboard;
use App\Modules\Ordering\Application\DTOs\SalesOverview;
use App\Modules\Ordering\Application\Ports\SoldOutItems;
use App\Modules\Ordering\Application\Queries\AdminOrderQuery;
use App\Modules\Ordering\Application\Queries\SalesQuery;
use App\Modules\Shared\Application\Ports\Clock;

/**
 * Collects the numbers of the dashboard. It changes nothing.
 */
final class ShowDashboard
{
    private const WEEK = 7;

    private const MONTH = 30;

    public function __construct(
        private readonly SalesQuery $sales,
        private readonly AdminOrderQuery $orders,
        private readonly SoldOutItems $soldOut,
        private readonly Clock $clock,
    ) {}

    /**
     * @param  bool  $withSales  false: no amount and no best seller leaves this class
     */
    public function handle(bool $withSales): Dashboard
    {
        $now = $this->clock->now();
        $week = $this->sales->perDay($now, self::WEEK);
        $today = $week[self::WEEK - 1];

        return new Dashboard(
            $today->orders,
            $this->orders->countByStatus(new AdminOrderFilter),
            $this->soldOut->products(),
            $this->soldOut->options(),
            $withSales ? new SalesOverview(
                $today,
                $week,
                $this->sales->bestSellers($now, self::WEEK),
                $this->sales->bestSellers($now, self::MONTH),
            ) : null,
        );
    }
}
