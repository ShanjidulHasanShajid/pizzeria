<?php

declare(strict_types=1);

namespace App\Modules\Customization\Infrastructure\Queries;

use App\Modules\Catalog\Application\DTOs\ComboChoiceView;
use App\Modules\Catalog\Application\DTOs\ComboSlotView;
use App\Modules\Catalog\Application\Queries\StorefrontCatalogQuery;
use App\Modules\Customization\Application\DTOs\ComboConfiguration;
use App\Modules\Customization\Application\DTOs\ConfigurableChoice;
use App\Modules\Customization\Application\DTOs\ConfigurableSlot;
use App\Modules\Customization\Application\DTOs\ProductOptionGroupView;
use App\Modules\Customization\Application\Queries\ComboConfigurationQuery;
use App\Modules\Customization\Application\Queries\ProductOptionsQuery;

/**
 * Slots and items from the Catalog module, the options of the items from this one.
 */
final class CatalogComboConfigurationQuery implements ComboConfigurationQuery
{
    public function __construct(
        private readonly StorefrontCatalogQuery $catalog,
        private readonly ProductOptionsQuery $options,
    ) {}

    public function forCombo(int $comboId): ?ComboConfiguration
    {
        $combo = $this->catalog->comboDetail($comboId);

        if ($combo === null) {
            return null;
        }

        $productIds = [];

        foreach ($combo->slots as $slot) {
            foreach ($slot->choices as $choice) {
                $productIds[$choice->productId] = $choice->productId;
            }
        }

        $groups = array_map(
            fn (array $ofProduct): array => array_values(array_filter($ofProduct, fn (ProductOptionGroupView $group): bool => $group->isRequired)),
            $this->options->forProducts(array_values($productIds)),
        );

        return new ComboConfiguration(
            $combo->comboId,
            $combo->bundlePrice,
            array_map(fn (ComboSlotView $slot): ConfigurableSlot => new ConfigurableSlot(
                $slot->id,
                $slot->name,
                $slot->quantity,
                array_map(fn (ComboChoiceView $choice): ConfigurableChoice => new ConfigurableChoice(
                    $choice->id,
                    $choice->productName,
                    $choice->variantLabel,
                    $choice->sizeTierId,
                    $choice->imagePath,
                    $choice->upcharge,
                    $choice->isDefault,
                    $choice->isAvailable,
                    $groups[$choice->productId] ?? [],
                ), $slot->choices),
            ), $combo->slots),
        );
    }
}
