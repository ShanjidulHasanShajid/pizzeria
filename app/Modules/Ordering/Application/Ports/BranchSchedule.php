<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Ports;

use App\Modules\Ordering\Domain\ValueObjects\OpeningPlan;
use DateTimeImmutable;

/**
 * When is a branch open? (Content owns the opening hours.)
 */
interface BranchSchedule
{
    /**
     * The open periods that touch these days, also one that began before. A branch that is unknown,
     * deleted or switched off is never open. Moments are in shop time, as the Clock port gives them.
     */
    public function plan(int $locationId, DateTimeImmutable $from, DateTimeImmutable $to): OpeningPlan;
}
