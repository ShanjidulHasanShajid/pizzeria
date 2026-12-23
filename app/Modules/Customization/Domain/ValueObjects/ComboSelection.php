<?php

declare(strict_types=1);

namespace App\Modules\Customization\Domain\ValueObjects;

use App\Modules\Shared\Domain\Exceptions\InvalidValue;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * What the customer chose for one combo: the picks per slot, and how many of the whole combo.
 * The same choice may be picked twice ("2 pizzas": Margherita and Margherita).
 * The picks are sorted, so the order of the clicks never matters.
 */
final readonly class ComboSelection
{
    /**
     * @param  array<int, list<ComboPick>>  $picks  slot id => picks
     */
    private function __construct(
        private int $comboId,
        private array $picks,
        private Quantity $quantity,
    ) {}

    /**
     * @param  array<int, array<int, ComboPick>>  $picks  slot id => picks
     */
    public static function of(int $comboId, array $picks, Quantity $quantity): self
    {
        if ($comboId < 1) {
            throw InvalidValue::because('Choose a valid combo.');
        }

        $clean = [];

        foreach ($picks as $slotId => $slotPicks) {
            if ($slotId < 1) {
                throw InvalidValue::because('Choose valid items for the combo.');
            }

            if ($slotPicks === []) {
                continue; // the same as a slot that is not mentioned
            }

            usort($slotPicks, fn (ComboPick $a, ComboPick $b): int => [$a->choiceId(), json_encode($a->options())] <=> [$b->choiceId(), json_encode($b->options())]);
            $clean[$slotId] = $slotPicks;
        }

        ksort($clean);

        return new self($comboId, $clean, $quantity);
    }

    public function comboId(): int
    {
        return $this->comboId;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    /**
     * @return list<ComboPick> empty when nothing was picked in this slot
     */
    public function picksFor(int $slotId): array
    {
        return $this->picks[$slotId] ?? [];
    }

    /**
     * @return list<int> the slots with at least one pick, sorted
     */
    public function slotIds(): array
    {
        return array_keys($this->picks);
    }

    /** The same combo with the same picks, whatever the quantity. The cart merges such lines. */
    public function isSameChoiceAs(self $other): bool
    {
        // == compares the picks by value; === would ask whether they are the same objects.
        return $this->comboId === $other->comboId && $this->picks == $other->picks;
    }
}
