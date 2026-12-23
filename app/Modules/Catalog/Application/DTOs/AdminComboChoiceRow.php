<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

final readonly class AdminComboChoiceRow
{
    /**
     * @param  Money  $price  what the item costs on its own
     * @param  string  $upchargeTaka  for the form field, for example "100.00"
     * @param  ?string  $problem  why customers cannot pick it now, for example "Sold out"; null when they can
     */
    public function __construct(
        public int $id,
        public int $productId,
        public int $variantId,
        public string $productName,
        public string $variantLabel,
        public Money $price,
        public string $upchargeTaka,
        public bool $isDefault,
        public ?string $problem,
    ) {}
}
