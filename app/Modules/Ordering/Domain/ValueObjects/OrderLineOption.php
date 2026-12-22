<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * A chosen option as it was when the order was placed. A free pick has the price zero.
 */
final readonly class OrderLineOption
{
    public function __construct(
        public string $groupTitle,
        public string $name,
        public Money $price,
    ) {}
}
