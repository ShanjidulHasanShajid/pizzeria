<?php

declare(strict_types=1);

namespace App\Modules\Customization\Domain\ValueObjects;

use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * The result of pricing one combo: bundle price + what the picks cost extra = the unit price,
 * and that times the quantity. fromParts() does the sums, like PricedLine.
 */
final readonly class PricedCombo
{
    /**
     * @param  list<PricedComboItem>  $items
     */
    private function __construct(
        private int $comboId,
        private string $comboName,
        private int $variantId,
        private Money $bundlePrice,
        private array $items,
        private Quantity $quantity,
        private Money $unitPrice,
        private Money $lineTotal,
    ) {}

    /**
     * @param  list<PricedComboItem>  $items
     */
    public static function fromParts(PricingCombo $combo, array $items, Quantity $quantity): self
    {
        $unitPrice = $combo->bundle()->price();

        foreach ($items as $item) {
            $unitPrice = $unitPrice->add($item->extra());
        }

        return new self(
            $combo->id(),
            $combo->name(),
            $combo->bundle()->id(),
            $combo->bundle()->price(),
            $items,
            $quantity,
            $unitPrice,
            $unitPrice->multiply($quantity),
        );
    }

    public function comboId(): int
    {
        return $this->comboId;
    }

    public function comboName(): string
    {
        return $this->comboName;
    }

    public function variantId(): int
    {
        return $this->variantId;
    }

    public function bundlePrice(): Money
    {
        return $this->bundlePrice;
    }

    /**
     * @return list<PricedComboItem> slot by slot; an item that was picked twice is there twice
     */
    public function items(): array
    {
        return $this->items;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    public function unitPrice(): Money
    {
        return $this->unitPrice;
    }

    public function lineTotal(): Money
    {
        return $this->lineTotal;
    }
}
