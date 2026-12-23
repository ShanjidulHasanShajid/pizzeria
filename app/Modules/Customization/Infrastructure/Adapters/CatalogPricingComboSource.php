<?php

declare(strict_types=1);

namespace App\Modules\Customization\Infrastructure\Adapters;

use App\Modules\Catalog\Application\DTOs\ComboChoiceFacts;
use App\Modules\Catalog\Application\DTOs\ComboPricingFacts;
use App\Modules\Catalog\Application\DTOs\ComboSlotFacts;
use App\Modules\Catalog\Application\Queries\ComboPricingQuery;
use App\Modules\Customization\Application\Ports\PricingComboSource;
use App\Modules\Customization\Domain\ValueObjects\PricingCombo;
use App\Modules\Customization\Domain\ValueObjects\PricingComboChoice;
use App\Modules\Customization\Domain\ValueObjects\PricingComboSlot;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * Gets the combo facts from the Catalog module, through its Application layer only.
 */
final class CatalogPricingComboSource implements PricingComboSource
{
    public function __construct(private readonly ComboPricingQuery $catalog) {}

    public function find(int $comboId): ?PricingCombo
    {
        $facts = $this->catalog->facts($comboId);

        return $facts === null ? null : $this->toCombo($facts);
    }

    public function findMany(array $comboIds): array
    {
        return array_map($this->toCombo(...), $this->catalog->factsFor($comboIds));
    }

    private function toCombo(ComboPricingFacts $facts): PricingCombo
    {
        return new PricingCombo(
            $facts->combo->productId,
            $facts->combo->name,
            $facts->combo->isVisible,
            $facts->combo->isAvailable,
            PricingFactsMapper::toVariant($facts->combo->variants[0]),
            $facts->availability,
            array_map(fn (ComboSlotFacts $slot): PricingComboSlot => new PricingComboSlot(
                $slot->id,
                $slot->name,
                Quantity::of($slot->quantity),
                array_map(fn (ComboChoiceFacts $choice): PricingComboChoice => new PricingComboChoice(
                    $choice->id,
                    $choice->item === null ? null : PricingFactsMapper::toProduct($choice->item),
                    $choice->variantId,
                    $choice->upcharge,
                    $choice->isDefault,
                ), $slot->choices),
            ), $facts->slots),
        );
    }
}
