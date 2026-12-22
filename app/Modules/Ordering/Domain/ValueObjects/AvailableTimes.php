<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

use DateTimeImmutable;

/**
 * The times a customer can choose.
 */
final readonly class AvailableTimes
{
    /**
     * @param  ?DateTimeImmutable  $earliest  when everything can be ready; null when not in the next days
     * @param  list<DateTimeImmutable>  $slots  in order
     */
    public function __construct(
        public bool $isAsapPossible,
        public ?DateTimeImmutable $earliest,
        public array $slots,
    ) {}

    public function isEmpty(): bool
    {
        return ! $this->isAsapPossible && $this->slots === [];
    }

    public function allows(RequestedTime $time): bool
    {
        if ($time->isAsap()) {
            return $this->isAsapPossible;
        }

        foreach ($this->slots as $slot) {
            if ($slot == $time->at()) {
                return true;
            }
        }

        return false;
    }
}
