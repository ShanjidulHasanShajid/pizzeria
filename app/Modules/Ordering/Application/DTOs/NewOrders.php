<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

/**
 * For the alert in the admin area.
 */
final readonly class NewOrders
{
    /**
     * @param  int  $pending  how many nobody has confirmed yet
     * @param  int  $latestId  of the newest order, whatever its status; 0 without orders
     */
    public function __construct(
        public int $pending,
        public int $latestId,
    ) {}
}
