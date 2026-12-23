<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

final readonly class AddComboSlotInput
{
    /**
     * @param  int  $quantity  how many picks the customer makes in this slot
     */
    public function __construct(
        public int $comboId,
        public string $name,
        public int $quantity,
    ) {}
}
