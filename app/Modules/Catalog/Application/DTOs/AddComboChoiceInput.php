<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

final readonly class AddComboChoiceInput
{
    public function __construct(
        public int $comboId,
        public int $slotId,
        public int $productId,
        public int $variantId,
        public Money $upcharge,
    ) {}
}
