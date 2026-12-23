<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * One item inside an ordered combo, as it was when the order was placed. The kitchen makes the items
 * and not the combo, so every item has its own station. The ids are only for ordering the same again.
 */
final readonly class OrderComboItem
{
    /**
     * @param  int  $quantity  how many of it are in ONE combo
     * @param  Money  $upcharge  for one of it
     * @param  list<OrderLineOption>  $options
     * @param  array<int, list<int>>  $optionIds  option group id => chosen option ids
     */
    public function __construct(
        public int $slotId,
        public string $slotName,
        public int $choiceId,
        public string $productName,
        public string $variantLabel,
        public string $kitchenStation,
        public int $quantity,
        public Money $upcharge,
        public array $options,
        public array $optionIds,
    ) {}

    /** For lists without prices: "2 × Margherita, Large (Crust: Thin)". */
    public function description(): string
    {
        $options = array_map(fn (OrderLineOption $option): string => "{$option->groupTitle}: {$option->name}", $this->options);

        return "{$this->quantity} × {$this->productName}, {$this->variantLabel}".($options === [] ? '' : ' ('.implode(', ', $options).')');
    }
}
