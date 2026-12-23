<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\DTOs;

/**
 * The answer for one of several combos: either the priced combo or the problem, never both.
 */
final readonly class QuotedCombo
{
    /**
     * @param  ?string  $problem  for the customer
     * @param  ?int  $slotId  the slot with the problem, or null when it is about the whole combo
     * @param  ?int  $optionGroupId  the option group with the problem
     */
    private function __construct(
        public ?PricedComboView $combo,
        public ?string $problem,
        public ?int $slotId = null,
        public ?int $optionGroupId = null,
    ) {}

    public static function priced(PricedComboView $combo): self
    {
        return new self($combo, null);
    }

    public static function refused(string $problem, ?int $slotId = null, ?int $optionGroupId = null): self
    {
        return new self(null, $problem, $slotId, $optionGroupId);
    }
}
