<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

use App\Modules\Shared\Domain\Exceptions\InvalidValue;

/**
 * The one-time key of a checkout visit. Two requests with the same key are the same order.
 */
final readonly class IdempotencyKey
{
    public const MAX_LENGTH = 64;

    private function __construct(private string $value) {}

    public static function fromString(string $value): self
    {
        if (preg_match('/^[A-Za-z0-9-]{16,'.self::MAX_LENGTH.'}$/D', $value) !== 1) {
            throw InvalidValue::because('This checkout is not valid any more. Reload the page.');
        }

        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
