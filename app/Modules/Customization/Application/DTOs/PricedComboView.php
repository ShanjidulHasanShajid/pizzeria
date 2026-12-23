<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\DTOs;

use App\Modules\Customization\Domain\ValueObjects\PricedCombo;
use App\Modules\Customization\Domain\ValueObjects\PricedOption;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * A priced combo for the outside world, like PricedLineView.
 */
final readonly class PricedComboView
{
    /**
     * @param  int  $variantId  the only variant of the combo: its bundle price
     * @param  list<PricedComboItemView>  $items  slot by slot
     */
    public function __construct(
        public int $comboId,
        public int $variantId,
        public array $items,
        public Money $unitPrice,
        public Money $lineTotal,
    ) {}

    public static function fromPricedCombo(PricedCombo $combo): self
    {
        $items = [];
        $quantities = [];

        foreach ($combo->items() as $item) {
            // Equal picks have equal ids, so they get the same key.
            $key = json_encode([$item->slotId(), $item->choiceId(), array_map(fn (PricedOption $option): int => $option->optionId(), $item->options())]);
            $items[$key] = $item;
            $quantities[$key] = ($quantities[$key] ?? 0) + 1;
        }

        return new self(
            $combo->comboId(),
            $combo->variantId(),
            array_map(PricedComboItemView::fromItem(...), array_values($items), array_values($quantities)),
            $combo->unitPrice(),
            $combo->lineTotal(),
        );
    }
}
