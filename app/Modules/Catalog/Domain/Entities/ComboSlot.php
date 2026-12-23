<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Entities;

use App\Modules\Catalog\Domain\Exceptions\InvalidCombo;
use App\Modules\Shared\Domain\Exceptions\InvalidValue;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;

/**
 * One part of a combo: "Choose 2 pizzas" with the pizzas that are allowed.
 * Part of the Product aggregate: change it only through the combo, which also keeps the names unique.
 * A slot with choices always has exactly one default. A slot with one choice is a fixed item.
 */
final class ComboSlot
{
    public const NAME_MAX_LENGTH = 100;

    /**
     * @param  list<ComboChoice>  $choices
     */
    private function __construct(
        private ?int $id,
        private string $name,
        private Quantity $quantity,
        private SortOrder $sort,
        private array $choices,
    ) {}

    /** A new slot without choices. The combo puts it at the end. */
    public static function create(string $name, Quantity $quantity): self
    {
        return new self(null, self::cleanName($name), $quantity, SortOrder::first(), []);
    }

    /**
     * @param  list<ComboChoice>  $choices
     */
    public static function reconstitute(int $id, string $name, Quantity $quantity, SortOrder $sort, array $choices): self
    {
        $defaults = 0;
        $variantIds = [];

        foreach ($choices as $choice) {
            $defaults += $choice->isDefault() ? 1 : 0;

            if (isset($variantIds[$choice->variantId()])) {
                throw InvalidCombo::duplicateChoice($name);
            }

            $variantIds[$choice->variantId()] = true;
        }

        if ($choices !== [] && $defaults !== 1) {
            throw InvalidCombo::notExactlyOneDefault($name);
        }

        return new self($id, self::cleanName($name), $quantity, $sort, $choices);
    }

    /** The same slot with the same choices, all without ids, for a copy of the combo. */
    public function copy(): self
    {
        return new self(null, $this->name, $this->quantity, $this->sort, array_map(
            fn (ComboChoice $choice): ComboChoice => $choice->copy(),
            $this->choices,
        ));
    }

    /** A clone gets its own choices, so changing it leaves the original alone. */
    public function __clone()
    {
        $this->choices = array_map(fn (ComboChoice $choice): ComboChoice => clone $choice, $this->choices);
    }

    public function change(string $name, Quantity $quantity): void
    {
        $this->name = self::cleanName($name);
        $this->quantity = $quantity;
    }

    public function moveTo(SortOrder $sort): void
    {
        $this->sort = $sort;
    }

    /** Adds a choice at the end. The first one becomes the default. */
    public function addChoice(ComboChoice $choice): void
    {
        if ($this->offersVariant($choice->variantId())) {
            throw InvalidCombo::duplicateChoice($this->name);
        }

        $choices = $this->choices();

        if ($choices === []) {
            $choice->markAsDefault();
            $choice->moveTo(SortOrder::first());
        } else {
            $choice->unmarkAsDefault();
            $choice->moveTo($choices[count($choices) - 1]->sort()->next());
        }

        $this->choices[] = $choice;
    }

    /** When the default is removed, the first remaining choice becomes the default. */
    public function removeChoice(int $choiceId): void
    {
        $removed = $this->choice($choiceId);

        $this->choices = array_values(array_filter(
            $this->choices,
            fn (ComboChoice $choice): bool => $choice !== $removed,
        ));

        if ($removed->isDefault() && $this->choices !== []) {
            $this->choices()[0]->markAsDefault();
        }
    }

    public function changeUpcharge(int $choiceId, Money $upcharge): void
    {
        $this->choice($choiceId)->changeUpcharge($upcharge);
    }

    public function setDefaultChoice(int $choiceId): void
    {
        $newDefault = $this->choice($choiceId);

        foreach ($this->choices as $choice) {
            $choice->unmarkAsDefault();
        }

        $newDefault->markAsDefault();
    }

    public function offersVariant(int $variantId): bool
    {
        foreach ($this->choices as $choice) {
            if ($choice->variantId() === $variantId) {
                return true;
            }
        }

        return false;
    }

    /** Names are compared without case and outer spaces. */
    public function hasName(string $name): bool
    {
        return mb_strtolower($this->name) === mb_strtolower(trim($name));
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    /** How many picks the customer makes here. */
    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    public function sort(): SortOrder
    {
        return $this->sort;
    }

    /**
     * @return list<ComboChoice> in display order
     */
    public function choices(): array
    {
        $choices = $this->choices;
        usort($choices, fn (ComboChoice $a, ComboChoice $b): int => $a->sort()->value() <=> $b->sort()->value());

        return $choices;
    }

    /** Null only while the slot has no choices. */
    public function defaultChoice(): ?ComboChoice
    {
        foreach ($this->choices as $choice) {
            if ($choice->isDefault()) {
                return $choice;
            }
        }

        return null;
    }

    private function choice(int $choiceId): ComboChoice
    {
        foreach ($this->choices as $choice) {
            if ($choice->id() === $choiceId) {
                return $choice;
            }
        }

        throw InvalidCombo::unknownChoice($choiceId);
    }

    private static function cleanName(string $name): string
    {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw InvalidValue::because('A slot name must be 1 to 100 characters.');
        }

        return $name;
    }
}
