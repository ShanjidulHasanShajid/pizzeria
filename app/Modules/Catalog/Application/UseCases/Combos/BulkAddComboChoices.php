<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\UseCases\Combos;

use App\Modules\Catalog\Application\DTOs\BulkAddComboChoicesInput;
use App\Modules\Catalog\Application\DTOs\BulkAddComboChoicesResult;
use App\Modules\Catalog\Application\Services\ComboEditor;
use App\Modules\Catalog\Domain\Entities\ComboChoice;
use App\Modules\Catalog\Domain\Entities\Product;
use App\Modules\Catalog\Domain\Enums\ProductType;
use App\Modules\Catalog\Domain\Repositories\CategoryRepository;
use App\Modules\Catalog\Domain\Repositories\ProductRepository;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;

/**
 * "Every large pizza": adds all standard items of a category and its sub-categories that have
 * this size. Items the slot offers already are skipped, so it is safe to run again after
 * new products were added to the menu.
 */
final class BulkAddComboChoices
{
    public function __construct(
        private readonly ComboEditor $combos,
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
    ) {}

    public function handle(BulkAddComboChoicesInput $input): BulkAddComboChoicesResult
    {
        if ($this->categories->find($input->categoryId) === null) {
            throw ValidationFailed::forField('category_id', 'Choose an existing category.');
        }

        return $this->combos->change($input->comboId, function (Product $combo) use ($input): BulkAddComboChoicesResult {
            $added = 0;
            $alreadyOffered = 0;

            foreach ($this->products->findInCategory($input->categoryId) as $item) {
                $variantId = $this->variantOfSize($item, $input->size);

                if ($variantId === null) {
                    continue;
                }

                if ($combo->slot($input->slotId)->offersVariant($variantId)) {
                    $alreadyOffered++;

                    continue;
                }

                $combo->addSlotChoice($input->slotId, ComboChoice::of($item, $variantId, $input->upcharge));
                $added++;
            }

            if ($added + $alreadyOffered === 0) {
                throw ValidationFailed::forField('size', 'No item in this category has this size.');
            }

            return new BulkAddComboChoicesResult($added, $alreadyOffered);
        });
    }

    /** Null when the item does not come in this size, or can never be part of a combo. */
    private function variantOfSize(Product $item, string $size): ?int
    {
        if ($item->type() !== ProductType::Standard) {
            return null;
        }

        foreach ($item->variants() as $variant) {
            if ($variant->hasLabel($size)) {
                return $variant->id();
            }
        }

        return null;
    }
}
