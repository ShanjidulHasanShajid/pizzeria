<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

use App\Modules\Shared\Domain\Exceptions\InvalidValue;
use DateTimeImmutable;

/**
 * A branch is open from this moment until that one. The first moment is inside, the last is not.
 */
final readonly class OpenPeriod
{
    public function __construct(
        public DateTimeImmutable $from,
        public DateTimeImmutable $to,
    ) {
        if ($to <= $from) {
            throw InvalidValue::because('An open period must end after it starts.');
        }
    }

    public function minutes(): int
    {
        return intdiv($this->to->getTimestamp() - $this->from->getTimestamp(), 60);
    }

    public function contains(DateTimeImmutable $moment): bool
    {
        return $moment >= $this->from && $moment < $this->to;
    }
}
