<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Adapters;

use App\Modules\Content\Application\DTOs\OpeningPeriod;
use App\Modules\Content\Application\Queries\BranchScheduleQuery;
use App\Modules\Ordering\Application\Ports\BranchSchedule;
use App\Modules\Ordering\Domain\ValueObjects\OpeningPlan;
use App\Modules\Ordering\Domain\ValueObjects\OpenPeriod;
use DateTimeImmutable;

final class ContentBranchSchedule implements BranchSchedule
{
    public function __construct(private readonly BranchScheduleQuery $schedule) {}

    public function plan(int $locationId, DateTimeImmutable $from, DateTimeImmutable $to): OpeningPlan
    {
        return OpeningPlan::of(...array_map(
            fn (OpeningPeriod $period): OpenPeriod => new OpenPeriod($period->opensAt, $period->closesAt),
            $this->schedule->periodsBetween($locationId, $from, $to),
        ));
    }
}
