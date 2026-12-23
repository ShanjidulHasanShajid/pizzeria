<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

final readonly class CancelOrderInput
{
    /**
     * @param  string  $reason  the customer can read it
     */
    public function __construct(
        public int $orderId,
        public string $reason,
        public int $cancelledBy,
    ) {}
}
