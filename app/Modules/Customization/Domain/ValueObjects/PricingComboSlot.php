<?php

declare(strict_types=1);

namespace App\Modules\Customization\Domain\ValueObjects;

use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * One slot of a combo, as the pricing engine sees it.
 */
final readonly class PricingComboSlot
{
    /**
     * @param  Quantity  $quantity  how many picks the customer makes
     * @param  list<PricingComboChoice>  $choices
     */
    public function __construct(
        private int $id,
        private string $name,
        private Quantity $quantity,
        private array $choices,
    ) {}

    public function id(): int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    public function choice(int $choiceId): ?PricingComboChoice
    {
        foreach ($this->choices as $choice) {
            if ($choice->id() === $choiceId) {
                return $choice;
            }
        }

        return null;
    }

    public function defaultChoice(): ?PricingComboChoice
    {
        foreach ($this->choices as $choice) {
            if ($choice->isDefault()) {
                return $choice;
            }
        }

        return null;
    }
}
