<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

/**
 * The branch that would make this order.
 */
final readonly class ServingBranch
{
    public function __construct(
        public int $id,
        public string $name,
        public bool $isActive,
        public bool $isPickupAvailable,
    ) {}
}
