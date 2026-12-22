<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\ValueObjects;

use App\Modules\Shared\Domain\Exceptions\InvalidValue;

/**
 * The minutes from ordering until a product can be ready. A pizza takes 25; a cake is sold from
 * stock and takes 0. When the stock is gone, the admin switches the product off
 * (owner-decided 2026-12-22: nothing is ordered days ahead).
 */
final readonly class LeadTime
{
    /** Four hours. Anything longer is almost certainly a typing mistake. */
    public const MAX_MINUTES = 240;

    private function __construct(private int $minutes)
    {
        if ($minutes < 0 || $minutes > self::MAX_MINUTES) {
            throw InvalidValue::because('A lead time must be between 0 minutes and 4 hours.');
        }
    }

    public static function ofMinutes(int $minutes): self
    {
        return new self($minutes);
    }

    public static function fromStock(): self
    {
        return new self(0);
    }

    public function minutes(): int
    {
        return $this->minutes;
    }

    /**
     * Short text for the product page.
     */
    public function label(): string
    {
        return $this->minutes === 0 ? 'Ready now' : 'Ready in about '.self::duration($this->minutes);
    }

    public function equals(self $other): bool
    {
        return $this->minutes === $other->minutes;
    }

    /** 25 -> "25 min", 120 -> "2 h", 90 -> "1 h 30 min". */
    private static function duration(int $minutes): string
    {
        if ($minutes < 60) {
            return "{$minutes} min";
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $rest === 0 ? "{$hours} h" : "{$hours} h {$rest} min";
    }
}
