<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Queries;

use App\Modules\Catalog\Application\DTOs\ProductPricingFacts;
use App\Modules\Catalog\Application\DTOs\VariantPricingFacts;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ProductVariant as ProductVariantModel;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * What things cost, without the texts and pictures of the shop pages. A class of its own, because the shop
 * pages ask for savings, savings ask for prices, and prices must not ask the shop pages again.
 */
final class ProductPricingFactsReader
{
    public function __construct(private readonly ProductVisibility $visibility) {}

    /**
     * See StorefrontCatalogQuery::pricingFactsFor().
     *
     * @param  list<int>  $productIds
     * @return array<int, ProductPricingFacts> product id => facts
     */
    public function factsFor(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $visibleIds = $this->visibility->publishedProducts()->whereKey($productIds)->pluck('id')->all();
        $facts = [];

        foreach (ProductModel::query()->with('variants')->whereKey($productIds)->get() as $product) {
            $facts[$product->id] = new ProductPricingFacts(
                productId: $product->id,
                name: $product->name,
                isVisible: in_array($product->id, $visibleIds, true),
                isAvailable: $product->is_available,
                variants: array_values($product->variants->sortBy('sort')->map(fn (ProductVariantModel $variant): VariantPricingFacts => new VariantPricingFacts(
                    id: $variant->id,
                    label: $variant->label,
                    price: Money::fromPoisha($variant->price),
                    sizeTierId: $variant->size_tier_id,
                    isAvailable: $variant->is_available,
                ))->all()),
            );
        }

        return $facts;
    }
}
