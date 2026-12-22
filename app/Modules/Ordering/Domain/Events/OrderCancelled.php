<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Events;

use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Shared\Domain\Events\DomainEvent;
use DateTimeImmutable;

final readonly class OrderCancelled extends DomainEvent
{
    public function __construct(
        public OrderNumber $number,
        public string $reason,
        DateTimeImmutable $occurredAt,
    ) {
        parent::__construct($occurredAt);
    }
}
