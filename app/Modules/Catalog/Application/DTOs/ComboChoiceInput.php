<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

/**
 * Which choice, for actions that need nothing else.
 */
final readonly class ComboChoiceInput
{
    public function __construct(
        public int $comboId,
        public int $slotId,
        public int $choiceId,
    ) {}
}
