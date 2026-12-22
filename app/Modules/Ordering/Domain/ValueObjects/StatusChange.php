<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

use App\Modules\Ordering\Domain\Enums\OrderStatus;
use DateTimeImmutable;

/**
 * One row of the history of an order. It is never changed.
 */
final readonly class StatusChange
{
    /**
     * @param  ?OrderStatus  $from  null for the first row
     * @param  ?int  $changedBy  user id; null for a guest or the system
     */
    public function __construct(
        public ?OrderStatus $from,
        public OrderStatus $to,
        public ?string $note,
        public ?int $changedBy,
        public DateTimeImmutable $at,
    ) {}
}
