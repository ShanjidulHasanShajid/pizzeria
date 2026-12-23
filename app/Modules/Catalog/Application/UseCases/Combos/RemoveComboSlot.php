<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\UseCases\Combos;

use App\Modules\Catalog\Application\DTOs\ComboSlotInput;
use App\Modules\Catalog\Application\Services\ComboEditor;
use App\Modules\Catalog\Domain\Entities\Product;

/**
 * Removes a slot with its choices. The last slot of a combo that is on the site stays.
 */
final class RemoveComboSlot
{
    public function __construct(private readonly ComboEditor $combos) {}

    public function handle(ComboSlotInput $input): void
    {
        $this->combos->change($input->comboId, fn (Product $combo) => $combo->removeSlot($input->slotId));
    }
}
