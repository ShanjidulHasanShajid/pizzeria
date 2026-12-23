<?php

declare(strict_types=1);

namespace App\Modules\Cart\Application\DTOs;

/**
 * One item picked in a combo: slot, choice and the required options of that item. Only ids.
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
