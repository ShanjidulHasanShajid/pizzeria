<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Events;

use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Shared\Domain\Events\DomainEvent;
use DateTimeImmutable;

/**
 * The order took the next step. Cancelling has its own event, so nobody gets two messages.
 */
final readonly class OrderStatusChanged extends DomainEvent
{
    public function __construct(
        public OrderNumber $number,
        public OrderStatus $from,
        public OrderStatus $to,
        DateTimeImmutable $occurredAt,
    ) {
        parent::__construct($occurredAt);
    }
}
