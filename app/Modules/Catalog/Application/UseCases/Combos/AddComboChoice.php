<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\UseCases\Combos;

use App\Modules\Catalog\Application\DTOs\AddComboChoiceInput;
use App\Modules\Catalog\Application\Services\ComboEditor;
use App\Modules\Catalog\Domain\Entities\ComboChoice;
use App\Modules\Catalog\Domain\Entities\Product;
use App\Modules\Catalog\Domain\Repositories\ProductRepository;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;

/**
 * Adds one item in one size to a slot. The first choice of a slot becomes its default.
 */
final class AddComboChoice
{
    public function __construct(
        private readonly ComboEditor $combos,
        private readonly ProductRepository $products,
    ) {}

    public function handle(AddComboChoiceInput $input): void
    {
        $this->combos->change($input->comboId, function (Product $combo) use ($input): void {
            $item = $this->products->find($input->productId)
                ?? throw ValidationFailed::forField('item', 'Choose an existing item.');

            $combo->addSlotChoice($input->slotId, ComboChoice::of($item, $input->variantId, $input->upcharge));
        });
    }
}
