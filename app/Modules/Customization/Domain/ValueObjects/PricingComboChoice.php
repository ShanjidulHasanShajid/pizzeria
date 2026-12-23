<?php

declare(strict_types=1);

namespace App\Modules\Customization\Domain\ValueObjects;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * One choice of a slot, as the pricing engine sees it: the item, its fixed size and the upcharge.
 */
final readonly class PricingComboChoice
{
    /**
     * @param  ?PricingProduct  $item  null when the product is deleted
     */
    public function __construct(
        private int $id,
        private ?PricingProduct $item,
        private int $variantId,
        private Money $upcharge,
        private bool $isDefault,
    ) {}

    public function id(): int
    {
        return $this->id;
    }

    public function item(): ?PricingProduct
    {
        return $this->item;
    }

    /** Null when the product or this size of it is deleted. */
    public function variant(): ?PricingVariant
    {
        return $this->item?->variant($this->variantId);
    }

    public function upcharge(): Money
    {
        return $this->upcharge;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }
}
