<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\UseCases\Combos;

use App\Modules\Catalog\Application\DTOs\ComboChoiceInput;
use App\Modules\Catalog\Application\Services\ComboEditor;
use App\Modules\Catalog\Domain\Entities\Product;

/**
 * Removes a choice from a slot. The last choice stays while the combo is on the site.
 */
final class RemoveComboChoice
{
    public function __construct(private readonly ComboEditor $combos) {}

    public function handle(ComboChoiceInput $input): void
    {
        $this->combos->change($input->comboId, fn (Product $combo) => $combo->removeSlotChoice($input->slotId, $input->choiceId));
    }
}
