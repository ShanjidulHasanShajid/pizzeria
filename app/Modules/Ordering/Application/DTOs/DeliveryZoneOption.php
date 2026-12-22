<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * A zone the customer can choose.
 */
final readonly class DeliveryZoneOption
{
    public function __construct(
        public int $id,
        public string $name,
        public Money $fee,
        public Money $minimumOrder,
    ) {}
}
