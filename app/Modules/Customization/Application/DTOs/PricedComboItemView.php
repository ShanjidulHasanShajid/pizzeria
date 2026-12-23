<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\DTOs;

use App\Modules\Customization\Domain\ValueObjects\PricedComboItem;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * One item of a priced combo. The same item with the same options is one entry with a quantity.
 */
final readonly class PricedComboItemView
{
    /**
     * @param  int  $quantity  how many of it are in ONE combo
     * @param  Money  $upcharge  for one of it
     * @param  list<PricedOptionView>  $options
     */
    public function __construct(
        public int $slotId,
        public string $slotName,
        public int $choiceId,
        public int $productId,
        public string $productName,
        public string $variantLabel,
        public int $quantity,
        public Money $upcharge,
        public array $options,
    ) {}

    public static function fromItem(PricedComboItem $item, int $quantity): self
    {
        return new self(
            $item->slotId(),
            $item->slotName(),
            $item->choiceId(),
            $item->productId(),
            $item->productName(),
            $item->variantLabel(),
            $quantity,
            $item->upcharge(),
            array_map(PricedOptionView::fromPricedOption(...), $item->options()),
        );
    }
}
