<?php

declare(strict_types=1);

namespace App\Modules\Customization\Domain\ValueObjects;

use App\Modules\Shared\Domain\ValueObjects\DateRange;

/**
 * The facts about one combo that the pricing engine needs. The combo itself belongs to the
 * Catalog module, see PricingProduct.
 */
final readonly class PricingCombo
{
    /**
     * @param  PricingVariant  $bundle  the only variant: its price is the bundle price
     * @param  DateRange  $availability  when it can be ordered
     * @param  list<PricingComboSlot>  $slots  in display order
     */
    public function __construct(
        private int $id,
        private string $name,
        private bool $isPublished,
        private bool $isAvailable,
        private PricingVariant $bundle,
        private DateRange $availability,
        private array $slots,
    ) {}

    public function id(): int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function isPublished(): bool
    {
        return $this->isPublished;
    }

    /** Neither the combo nor its bundle price is switched to sold out. */
    public function isAvailable(): bool
    {
        return $this->isAvailable && $this->bundle->isAvailable();
    }

    public function bundle(): PricingVariant
    {
        return $this->bundle;
    }

    public function availability(): DateRange
    {
        return $this->availability;
    }

    /**
     * @return list<PricingComboSlot>
     */
    public function slots(): array
    {
        return $this->slots;
    }
}
