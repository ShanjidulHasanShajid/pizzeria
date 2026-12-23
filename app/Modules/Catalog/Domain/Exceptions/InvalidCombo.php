<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Exceptions;

use App\Modules\Shared\Domain\Exceptions\DomainException;

/**
 * A combo's slots, choices or dates break a rule (docs/business-rules.md section 6).
 */
final class InvalidCombo extends DomainException
{
    public static function notACombo(string $productName): self
    {
        return new self("\"{$productName}\" is not a combo. Only combos have slots and dates.");
    }

    public static function noSlots(): self
    {
        return new self('A combo needs at least one slot before it can be on the site.');
    }

    public static function slotWithoutChoices(string $slot): self
    {
        return new self("\"{$slot}\" has no choices. On the site, every slot of a combo needs at least one.");
    }

    public static function duplicateSlotName(string $slot): self
    {
        return new self("This combo already has a slot called \"{$slot}\".");
    }

    public static function unknownSlot(int $slotId): self
    {
        return new self("Slot {$slotId} does not belong to this combo.");
    }

    public static function slotOrderDoesNotMatch(): self
    {
        return new self('The list must contain every slot of the combo once. Reload the page and try again.');
    }

    public static function onlyStandardProducts(string $productName): self
    {
        return new self("\"{$productName}\" cannot be a choice. Only normal menu items can be part of a combo.");
    }

    public static function unknownVariant(string $productName): self
    {
        return new self("Choose a size of \"{$productName}\".");
    }

    public static function duplicateChoice(string $slot): self
    {
        return new self("\"{$slot}\" already offers this item in this size.");
    }

    public static function unknownChoice(int $choiceId): self
    {
        return new self("Choice {$choiceId} does not belong to this slot.");
    }

    public static function notExactlyOneDefault(string $slot): self
    {
        return new self("Exactly one choice of \"{$slot}\" must be the default.");
    }
}
