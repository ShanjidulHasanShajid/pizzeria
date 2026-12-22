<?php

declare(strict_types=1);

namespace Tests\Unit\Ordering\Fakes;

use App\Modules\Ordering\Application\Ports\BranchSchedule;
use App\Modules\Ordering\Domain\ValueObjects\OpeningPlan;
use App\Modules\Ordering\Domain\ValueObjects\OpenPeriod;
use DateTimeImmutable;

/**
 * Every branch is open every day from 11:00 to 23:00.
 */
final class DailySchedule implements BranchSchedule
{
    public function plan(int $locationId, DateTimeImmutable $from, DateTimeImmutable $to): OpeningPlan
    {
        $periods = [];

        for ($day = $from->setTime(0, 0); $day < $to; $day = $day->modify('+1 day')) {
            $periods[] = new OpenPeriod($day->setTime(11, 0), $day->setTime(23, 0));
        }

        return OpeningPlan::of(...$periods);
    }
}
