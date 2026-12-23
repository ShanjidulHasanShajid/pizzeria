<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * One item in one size that can become a choice of a combo.
 */
final readonly class ComboItemOption
{
    public function __construct(
        public int $productId,
        public int $variantId,
        public string $categoryName,
        public string $productName,
        public string $variantLabel,
        public Money $price,
    ) {}
}
