<?php

declare(strict_types=1);

namespace App\Modules\Cart\Domain\ValueObjects;

use App\Modules\Shared\Domain\Exceptions\InvalidValue;

/**
 * One item picked in a combo: which slot, which choice, and the required options of that item. Only ids.
 */
final readonly class ComboPick
{
    private function __construct(
        private int $slotId,
        private int $choiceId,
        private ChosenOptions $options,
    ) {}

    public static function of(int $slotId, int $choiceId, ChosenOptions $options): self
    {
        if ($slotId < 1 || $choiceId < 1) {
            throw InvalidValue::because('Choose valid items for the combo.');
        }

        return new self($slotId, $choiceId, $options);
    }

    public function slotId(): int
    {
        return $this->slotId;
    }

    public function choiceId(): int
    {
        return $this->choiceId;
    }

    public function options(): ChosenOptions
    {
        return $this->options;
    }
}
