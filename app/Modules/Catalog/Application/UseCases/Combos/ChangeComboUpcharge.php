<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\UseCases\Combos;

use App\Modules\Catalog\Application\DTOs\ChangeComboUpchargeInput;
use App\Modules\Catalog\Application\Services\ComboEditor;
use App\Modules\Catalog\Domain\Entities\Product;

/**
 * Changes what a customer pays extra for one choice.
 */
final class ChangeComboUpcharge
{
    public function __construct(private readonly ComboEditor $combos) {}

    public function handle(ChangeComboUpchargeInput $input): void
    {
        $this->combos->change($input->comboId, fn (Product $combo) => $combo->changeSlotChoiceUpcharge($input->slotId, $input->choiceId, $input->upcharge));
    }
}
