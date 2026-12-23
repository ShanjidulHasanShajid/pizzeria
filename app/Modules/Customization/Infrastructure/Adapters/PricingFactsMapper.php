<?php

declare(strict_types=1);

namespace App\Modules\Customization\Infrastructure\Adapters;

use App\Modules\Catalog\Application\DTOs\ProductPricingFacts;
use App\Modules\Catalog\Application\DTOs\VariantPricingFacts;
use App\Modules\Customization\Domain\ValueObjects\PricingProduct;
use App\Modules\Customization\Domain\ValueObjects\PricingVariant;

/**
 * Turns the Catalog module's facts into what the pricing engine reads. Used for normal
 * items and for the items inside a combo.
 */
final class PricingFactsMapper
{
    public static function toProduct(ProductPricingFacts $facts): PricingProduct
    {
        return new PricingProduct(
            $facts->productId,
            $facts->name,
            $facts->isVisible,
            $facts->isAvailable,
            array_map(self::toVariant(...), $facts->variants),
        );
    }

    public static function toVariant(VariantPricingFacts $facts): PricingVariant
    {
        return new PricingVariant($facts->id, $facts->label, $facts->price, $facts->sizeTierId, $facts->isAvailable);
    }
}
