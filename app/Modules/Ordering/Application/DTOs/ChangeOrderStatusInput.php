<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\Enums\OrderStatus;

final readonly class ChangeOrderStatusInput
{
    /**
     * @param  string  $note  for staff only, may be empty
     */
    public function __construct(
        public int $orderId,
        public OrderStatus $status,
        public string $note,
        public int $changedBy,
    ) {}
}
