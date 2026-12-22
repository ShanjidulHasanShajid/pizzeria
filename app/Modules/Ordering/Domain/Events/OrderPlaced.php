<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Events;

use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Shared\Domain\Events\DomainEvent;
use App\Modules\Shared\Domain\ValueObjects\Money;
use DateTimeImmutable;

final readonly class OrderPlaced extends DomainEvent
{
    /**
     * @param  ?int  $userId  null for a guest
     */
    public function __construct(
        public OrderNumber $number,
        public ?int $userId,
        public Money $total,
        DateTimeImmutable $occurredAt,
    ) {
        parent::__construct($occurredAt);
    }
}
