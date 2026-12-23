<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

use App\Modules\Catalog\Domain\Enums\ProductType;
use DateTimeImmutable;

/**
 * Everything the product form sends (except images, which are managed on their own).
 * Used by CreateProduct, and inside UpdateProductInput.
 */
final readonly class ProductFormInput
{
    /**
     * @param  ?string  $slug  null or empty: made from the name (create) or kept (update)
     * @param  list<VariantInput>  $variants  in display order; exactly one is the default
     * @param  list<int>  $tagIds
     * @param  ProductType  $type  read by CreateProduct only: the type of a saved product never changes
     * @param  ?DateTimeImmutable  $availableFrom  first moment of a limited offer; only combos have dates
     * @param  ?DateTimeImmutable  $availableUntil  last moment of a limited offer
     * @param  bool  $isGiftable  a gift box; only a combo can be one
     */
    public function __construct(
        public int $categoryId,
        public string $name,
        public ?string $slug,
        public ?string $shortDescription,
        public ?string $description,
        public int $leadTimeMinutes,
        public bool $isNew,
        public bool $isHot,
        public bool $isPublished,
        public bool $isAvailable,
        public array $variants,
        public array $tagIds,
        public ProductType $type = ProductType::Standard,
        public ?DateTimeImmutable $availableFrom = null,
        public ?DateTimeImmutable $availableUntil = null,
        public bool $isGiftable = false,
    ) {}
}
