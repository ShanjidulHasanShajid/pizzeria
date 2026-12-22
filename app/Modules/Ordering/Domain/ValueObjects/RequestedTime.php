<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

use DateTimeImmutable;
use DateTimeZone;

/**
 * When the customer wants the order: as soon as possible, or at a time.
 */
final readonly class RequestedTime
{
    public const ASAP = 'asap';

    /** How a time is written in the form. */
    public const FORMAT = 'Y-m-d H:i';

    private function __construct(private ?DateTimeImmutable $at) {}

    public static function asap(): self
    {
        return new self(null);
    }

    public static function atMoment(DateTimeImmutable $moment): self
    {
        return new self($moment);
    }

    /**
     * From the form: "asap" or "2026-11-26 18:30" in shop time. Null when nothing usable was chosen.
     */
    public static function tryFrom(string $input, DateTimeZone $shopTime): ?self
    {
        if ($input === self::ASAP) {
            return self::asap();
        }

        $moment = DateTimeImmutable::createFromFormat('!'.self::FORMAT, $input, $shopTime);

        // PHP turns 2026-02-30 into 2026-03-02, so the result must read like the input.
        return $moment === false || $moment->format(self::FORMAT) !== $input ? null : new self($moment);
    }

    public function isAsap(): bool
    {
        return $this->at === null;
    }

    /** Null for as soon as possible. */
    public function at(): ?DateTimeImmutable
    {
        return $this->at;
    }
}
