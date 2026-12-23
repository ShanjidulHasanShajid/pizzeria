<?php

declare(strict_types=1);

namespace App\Modules\Customization\Domain\ValueObjects;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * One picked item of a priced combo. The item itself is part of the bundle price, so only the
 * upcharge and its options cost extra.
 */
final readonly class PricedComboItem
{
    /**
     * @param  PricedLine  $item  the picked product with its options. Its own price is NOT charged
     */
    public function __construct(
        private int $slotId,
        private string $slotName,
        private int $choiceId,
        private Money $upcharge,
        private PricedLine $item,
    ) {}

    public function slotId(): int
    {
        return $this->slotId;
    }

    public function slotName(): string
    {
        return $this->slotName;
    }

    public function choiceId(): int
    {
        return $this->choiceId;
    }

    public function upcharge(): Money
    {
        return $this->upcharge;
    }

    public function productId(): int
    {
        return $this->item->productId();
    }

    public function productName(): string
    {
        return $this->item->productName();
    }

    public function variantId(): int
    {
        return $this->item->variantId();
    }

    public function variantLabel(): string
    {
        return $this->item->variantLabel();
    }

    /**
     * @return list<PricedOption>
     */
    public function options(): array
    {
        return $this->item->options();
    }

    /** What this pick adds to the bundle price. */
    public function extra(): Money
    {
        $extra = $this->upcharge;

        foreach ($this->item->options() as $option) {
            $extra = $extra->add($option->charged());
        }

        return $extra;
    }
}
