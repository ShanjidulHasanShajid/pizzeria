<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

final readonly class ComboChoiceFacts
{
    /**
     * @param  ?ProductPricingFacts  $item  null when the product is deleted
     */
    public function __construct(
        public int $id,
        public ?ProductPricingFacts $item,
        public int $variantId,
        public Money $upcharge,
        public bool $isDefault,
    ) {}
}
