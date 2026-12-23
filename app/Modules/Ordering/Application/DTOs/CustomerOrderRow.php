<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Shared\Domain\ValueObjects\Money;
use DateTimeImmutable;

/**
 * An order in the list of its customer.
 */
final readonly class CustomerOrderRow
{
    /**
     * @param  string  $items  "2 × Margherita, 1 × Fries"
     */
    public function __construct(
        public string $number,
        public DateTimeImmutable $placedAt,
        public OrderType $type,
        public OrderStatus $status,
        public string $items,
        public Money $total,
    ) {}
}
