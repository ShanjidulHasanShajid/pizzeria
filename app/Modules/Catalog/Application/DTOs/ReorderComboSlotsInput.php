<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

final readonly class ReorderComboSlotsInput
{
    /**
     * @param  list<int>  $slotIds  every slot of the combo once, in the new order
     */
    public function __construct(
        public int $comboId,
        public array $slotIds,
    ) {}
}
