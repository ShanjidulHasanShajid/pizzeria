<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

final readonly class ChangeComboUpchargeInput
{
    public function __construct(
        public int $comboId,
        public int $slotId,
        public int $choiceId,
        public Money $upcharge,
    ) {}
}
