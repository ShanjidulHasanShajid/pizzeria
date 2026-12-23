<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\DTOs;

/**
 * One item the customer picked in a combo: the slot, the choice and the required options of that item. Only ids.
 */
final readonly class ComboPickInput
{
    /**
     * @param  array<int, list<int>>  $options  option group id => chosen option ids
     */
    public function __construct(
        public int $slotId,
        public int $choiceId,
        public array $options = [],
    ) {}
}
