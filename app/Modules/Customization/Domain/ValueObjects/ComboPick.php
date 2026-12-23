<?php

declare(strict_types=1);

namespace App\Modules\Customization\Domain\ValueObjects;

use App\Modules\Shared\Domain\Exceptions\InvalidValue;

/**
 * One pick in a combo slot: which choice, and the answers to the required questions of that item
 * ("Wing flavour: BBQ"). Only ids, like LineSelection.
 */
final readonly class ComboPick
{
    /**
     * @param  array<int, list<int>>  $options  option group id => chosen option ids
     */
    private function __construct(
        private int $choiceId,
        private array $options,
    ) {}

    /**
     * @param  array<int, array<int, int>>  $options  option group id => chosen option ids
     */
    public static function of(int $choiceId, array $options = []): self
    {
        if ($choiceId < 1) {
            throw InvalidValue::because('Choose a valid item.');
        }

        return new self($choiceId, LineSelection::cleanChoices($options));
    }

    public function choiceId(): int
    {
        return $this->choiceId;
    }

    /**
     * @return array<int, list<int>> option group id => chosen option ids, sorted
     */
    public function options(): array
    {
        return $this->options;
    }
}
