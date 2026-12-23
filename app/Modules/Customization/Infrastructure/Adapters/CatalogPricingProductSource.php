<?php

declare(strict_types=1);

namespace App\Modules\Customization\Infrastructure\Adapters;

use App\Modules\Catalog\Application\Queries\StorefrontCatalogQuery;
use App\Modules\Customization\Application\Ports\PricingProductSource;
use App\Modules\Customization\Domain\ValueObjects\PricingProduct;

/**
 * Gets the pricing facts from the Catalog module, through its Application layer only.
 */
final class CatalogPricingProductSource implements PricingProductSource
{
    public function __construct(private readonly StorefrontCatalogQuery $catalog) {}

    public function find(int $productId): ?PricingProduct
    {
        $facts = $this->catalog->pricingFacts($productId);

        return $facts === null ? null : PricingFactsMapper::toProduct($facts);
    }

    public function findMany(array $productIds): array
    {
        return array_map(PricingFactsMapper::toProduct(...), $this->catalog->pricingFactsFor($productIds));
    }
}
