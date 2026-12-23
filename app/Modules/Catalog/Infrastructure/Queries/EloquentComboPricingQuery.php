<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Queries;

use App\Modules\Catalog\Application\DTOs\ComboChoiceFacts;
use App\Modules\Catalog\Application\DTOs\ComboPricingFacts;
use App\Modules\Catalog\Application\DTOs\ComboSlotFacts;
use App\Modules\Catalog\Application\DTOs\ProductPricingFacts;
use App\Modules\Catalog\Application\Queries\ComboPricingQuery;
use App\Modules\Catalog\Domain\Enums\ProductType;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ComboChoice as ComboChoiceModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ComboSlot as ComboSlotModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Shared\Domain\ValueObjects\DateRange;
use App\Modules\Shared\Domain\ValueObjects\Money;

final class EloquentComboPricingQuery implements ComboPricingQuery
{
    public function __construct(private readonly ProductPricingFactsReader $prices) {}

    public function facts(int $comboId): ?ComboPricingFacts
    {
        return $this->factsFor([$comboId])[$comboId] ?? null;
    }

    public function factsFor(array $comboIds): array
    {
        if ($comboIds === []) {
            return [];
        }

        $combos = ProductModel::query()
            ->where('type', ProductType::Combo->value)
            ->with('comboSlots.choices')
            ->whereKey($comboIds)
            ->get();

        // The combos and all their items at once: the number of queries does not grow with the choices.
        $products = $this->prices->factsFor(array_values($combos
            ->flatMap(fn (ProductModel $combo): array => [$combo->id, ...$this->itemIds($combo)])
            ->unique()
            ->all()));
        $facts = [];

        foreach ($combos as $combo) {
            if (isset($products[$combo->id])) {
                $facts[$combo->id] = $this->toFacts($combo, $products);
            }
        }

        return $facts;
    }

    /**
     * @return list<int>
     */
    private function itemIds(ProductModel $combo): array
    {
        return array_values($combo->comboSlots
            ->flatMap(fn (ComboSlotModel $slot) => $slot->choices->map(fn (ComboChoiceModel $choice): int => $choice->product_id))
            ->all());
    }

    /**
     * @param  array<int, ProductPricingFacts>  $products  product id => facts, of the combo and of its items
     */
    private function toFacts(ProductModel $combo, array $products): ComboPricingFacts
    {
        return new ComboPricingFacts(
            $products[$combo->id],
            DateRange::between(
                $combo->available_from?->toDateTimeImmutable(),
                $combo->available_until?->toDateTimeImmutable(),
            ),
            array_values($combo->comboSlots->sortBy('sort')->map(fn (ComboSlotModel $slot): ComboSlotFacts => new ComboSlotFacts(
                $slot->id,
                $slot->name,
                $slot->quantity,
                array_values($slot->choices->sortBy('sort')->map(fn (ComboChoiceModel $choice): ComboChoiceFacts => new ComboChoiceFacts(
                    $choice->id,
                    $products[$choice->product_id] ?? null,
                    $choice->variant_id,
                    Money::fromPoisha($choice->upcharge),
                    $choice->is_default,
                ))->all()),
            ))->all()),
        );
    }
}
