<?php

declare(strict_types=1);

namespace App\Modules\Cart\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * The answer of the pricing engine: either the price with its parts, or why there is none.
 * A normal product has a variant label and options, a combo has its items.
 */
final readonly class LineQuote
{
    /**
     * @param  list<PricedCartOption>  $options
     * @param  ?string  $problem  for the customer; null when the line can be ordered
     * @param  ?int  $bundleVariantId  the only variant of a combo; null for a normal product
     * @param  list<PricedComboItem>  $comboItems
     */
    private function __construct(
        public ?string $variantLabel,
        public array $options,
        public ?Money $unitPrice,
        public ?Money $lineTotal,
        public ?string $problem,
        public ?int $bundleVariantId = null,
        public array $comboItems = [],
    ) {}

    /**
     * @param  list<PricedCartOption>  $options
     */
    public static function priced(string $variantLabel, array $options, Money $unitPrice, Money $lineTotal): self
    {
        return new self($variantLabel, $options, $unitPrice, $lineTotal, null);
    }

    /**
     * @param  list<PricedComboItem>  $items
     */
    public static function combo(int $bundleVariantId, array $items, Money $unitPrice, Money $lineTotal): self
    {
        return new self(null, [], $unitPrice, $lineTotal, null, $bundleVariantId, $items);
    }

    public static function refused(string $problem): self
    {
        return new self(null, [], null, null, $problem);
    }
}
