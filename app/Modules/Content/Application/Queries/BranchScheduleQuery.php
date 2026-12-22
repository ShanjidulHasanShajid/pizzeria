<?php

declare(strict_types=1);

namespace App\Modules\Content\Application\Queries;

use App\Modules\Content\Application\DTOs\OpeningPeriod;
use DateTimeImmutable;

/**
 * For other modules: when is a branch open? A branch that is unknown, deleted or switched off is
 * never open. Moments are in shop time, as the Clock port gives them.
 */
interface BranchScheduleQuery
{
    public function isOpenAt(int $locationId, DateTimeImmutable $moment): bool;

    /** The first opening after this moment, or null when the branch never opens. */
    public function nextOpeningAfter(int $locationId, DateTimeImmutable $moment): ?DateTimeImmutable;

    /**
     * Every period that is open at some moment between the two, also one that began before.
     *
     * @return list<OpeningPeriod> in order, with their full length
     */
    public function periodsBetween(int $locationId, DateTimeImmutable $from, DateTimeImmutable $to): array;
}
