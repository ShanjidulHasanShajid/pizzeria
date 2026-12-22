<?php

declare(strict_types=1);

namespace App\Modules\Content\Application\DTOs;

use DateTimeImmutable;

/**
 * A branch is open from this moment until that one, with real dates.
 */
final readonly class OpeningPeriod
{
    public function __construct(
        public DateTimeImmutable $opensAt,
        public DateTimeImmutable $closesAt,
    ) {}
}
