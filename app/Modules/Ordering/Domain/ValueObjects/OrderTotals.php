<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * The sums of an order: subtotal - discount + delivery fee, plus VAT only when the menu prices
 * do not include it. Nothing is added to the delivery fee.
 */
final readonly class OrderTotals
{
    private function __construct(
        public Money $subtotal,
        public Money $discount,
        public Money $deliveryFee,
        public Money $vat,
        public Money $total,
    ) {}

    /**
     * A discount above the subtotal is refused (Money is never negative).
     */
    public static function of(Money $subtotal, Money $discount, Money $deliveryFee, Money $vat, bool $isVatIncluded): self
    {
        $total = $subtotal->subtract($discount)->add($deliveryFee);

        return new self($subtotal, $discount, $deliveryFee, $vat, $isVatIncluded ? $total : $total->add($vat));
    }

    /** Rebuilds saved sums. Only the mapper and tests call this. */
    public static function reconstitute(Money $subtotal, Money $discount, Money $deliveryFee, Money $vat, Money $total): self
    {
        return new self($subtotal, $discount, $deliveryFee, $vat, $total);
    }

    /** False when VAT was added on top. */
    public function isVatIncluded(): bool
    {
        return $this->total->equals($this->subtotal->subtract($this->discount)->add($this->deliveryFee));
    }
}
