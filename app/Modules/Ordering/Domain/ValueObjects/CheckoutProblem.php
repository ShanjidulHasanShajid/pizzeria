<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

/**
 * Why the order cannot be placed (yet).
 */
final readonly class CheckoutProblem
{
    private function __construct(
        public string $field,
        public string $message,
        public bool $isMissingChoice,
    ) {}

    /** Something stands in the way. Shown at once. */
    public static function blocking(string $field, string $message): self
    {
        return new self($field, $message, false);
    }

    /** The customer has not chosen yet. Shown only when they try to order. */
    public static function missing(string $field, string $message): self
    {
        return new self($field, $message, true);
    }
}
