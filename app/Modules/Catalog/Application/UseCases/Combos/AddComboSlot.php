<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\UseCases\Combos;

use App\Modules\Catalog\Application\DTOs\AddComboSlotInput;
use App\Modules\Catalog\Application\Services\ComboEditor;
use App\Modules\Catalog\Domain\Entities\ComboSlot;
use App\Modules\Catalog\Domain\Entities\Product;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * Adds an empty slot at the end of a combo. Refused while the combo is on the site, because
 * an empty slot cannot be filled by a customer: hide the combo first.
 */
final class AddComboSlot
{
    public function __construct(private readonly ComboEditor $combos) {}

    public function handle(AddComboSlotInput $input): void
    {
        $this->combos->change($input->comboId, fn (Product $combo) => $combo->addSlot(ComboSlot::create($input->name, Quantity::of($input->quantity))));
    }
}
