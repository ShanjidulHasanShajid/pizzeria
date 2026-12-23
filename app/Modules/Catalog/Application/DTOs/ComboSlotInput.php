<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

/**
 * Which slot, for actions that need nothing else.
 */
final readonly class ComboSlotInput
{
    public function __construct(
        public int $comboId,
        public int $slotId,
    ) {}
}
