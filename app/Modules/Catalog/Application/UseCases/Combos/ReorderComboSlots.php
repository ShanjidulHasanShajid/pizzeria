<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\UseCases\Combos;

use App\Modules\Catalog\Application\DTOs\ReorderComboSlotsInput;
use App\Modules\Catalog\Application\Services\ComboEditor;
use App\Modules\Catalog\Domain\Entities\Product;

/**
 * Saves the order of the slots after a drag and drop.
 */
final class ReorderComboSlots
{
    public function __construct(private readonly ComboEditor $combos) {}

    public function handle(ReorderComboSlotsInput $input): void
    {
        $this->combos->change($input->comboId, fn (Product $combo) => $combo->reorderSlots($input->slotIds));
    }
}
