<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\UseCases\Combos;

use App\Modules\Catalog\Application\DTOs\UpdateComboSlotInput;
use App\Modules\Catalog\Application\Services\ComboEditor;
use App\Modules\Catalog\Domain\Entities\Product;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * Changes the name of a slot and how many picks it asks for.
 */
final class UpdateComboSlot
{
    public function __construct(private readonly ComboEditor $combos) {}

    public function handle(UpdateComboSlotInput $input): void
    {
        $this->combos->change($input->comboId, fn (Product $combo) => $combo->changeSlot($input->slotId, $input->name, Quantity::of($input->quantity)));
    }
}
