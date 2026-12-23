<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

use App\Modules\Catalog\Domain\Enums\ProductType;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * Everything the product page shows (website plan 4.6).
 * Option groups belong to the Customization module
 * (ProductConfigurationQuery), the slots of a combo are in ComboDetail.
 */
final readonly class ProductDetail
{
    /**
     * @param  list<VariantView>  $variants  not deleted, in sort order; unavailable ones included and marked
     * @param  list<ProductImageView>  $images  in sort order
     * @param  list<TagBadge>  $tags
     * @param  Money  $savings  "you save" of a combo; zero for everything else
     */
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
        public ProductType $type,
        public ?string $shortDescription,
        public ?string $description,
        public int $categoryId,
        public string $categoryName,
        public string $categorySlug,
        public string $leadTimeLabel,
        public bool $isNew,
        public bool $isHot,
        public bool $isGiftable,
        public bool $isAvailable,
        public array $variants,
        public array $images,
        public array $tags,
        public Money $savings,
    ) {}

    /**
     * The size that is chosen when the page opens: the default one, or when that is sold out the
     * first one that can be ordered. A visible product always has a size.
     */
    public function startVariant(): VariantView
    {
        $default = $this->variants[0];
        $firstAvailable = null;

        foreach ($this->variants as $variant) {
            if ($variant->isDefault) {
                $default = $variant;
            }

            if ($variant->isAvailable) {
                $firstAvailable ??= $variant;
            }
        }

        return $default->isAvailable ? $default : ($firstAvailable ?? $default);
    }
}
