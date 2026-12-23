<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\UseCases\Combos;

use App\Modules\Catalog\Application\DTOs\ComboChoiceInput;
use App\Modules\Catalog\Application\Services\ComboEditor;
use App\Modules\Catalog\Domain\Entities\Product;

/**
 * Makes a choice the one that is picked when the combo page opens. "You save" is based on it.
 */
final class SetDefaultComboChoice
{
    public function __construct(private readonly ComboEditor $combos) {}

    public function handle(ComboChoiceInput $input): void
    {
        $this->combos->change($input->comboId, fn (Product $combo) => $combo->setDefaultSlotChoice($input->slotId, $input->choiceId));
    }
}
