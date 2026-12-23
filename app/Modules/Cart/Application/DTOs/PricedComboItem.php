<?php

declare(strict_types=1);

namespace App\Modules\Cart\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * One item inside a priced combo line. The ids are for ordering the same again.
 */
final readonly class PricedComboItem
{
    /**
     * @param  int  $quantity  how many of it are in ONE combo
     * @param  Money  $upcharge  for one of it; zero for most items
     * @param  list<PricedCartOption>  $options
     * @param  array<int, list<int>>  $optionIds  option group id => chosen option ids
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
        public array $optionIds,
    ) {}
}
