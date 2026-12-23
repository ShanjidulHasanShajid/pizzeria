<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;
use DateTimeImmutable;

final readonly class DaySales
{
    /**
     * @param  int  $orders  without the cancelled ones
     * @param  Money  $sales  their totals, with the delivery fee
     */
    public function __construct(
        public DateTimeImmutable $day,
        public int $orders,
        public Money $sales,
    ) {}
}
