<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

final readonly class AdminComboSlotRow
{
    /**
     * @param  list<AdminComboChoiceRow>  $choices  in display order
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $quantity,
        public array $choices,
    ) {}
}
