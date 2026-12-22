<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Services;

use App\Modules\Ordering\Domain\ValueObjects\AvailableTimes;
use App\Modules\Ordering\Domain\ValueObjects\OpeningPlan;
use DateTimeImmutable;

/**
 * Which times can be offered? Nothing before now + the longest lead time in the cart, only inside
 * the opening hours, today and the next six days, every 30 minutes (owner-decided 2026-11-25).
 * After an opening the kitchen needs the lead time first: opening at 11:00 and 20 minutes make
 * 11:30 the first time (owner-decided 2026-12-22).
 * While the branch is closed, customers can still order for later.
 */
final class TimeSlots
{
    /** Today counts. */
    public const DAYS = 7;

    public const MINUTES = 30;

    /** The first moment that is not offered any more: midnight after the last day. */
    public function end(DateTimeImmutable $now): DateTimeImmutable
    {
        return $now->setTime(0, 0)->modify(sprintf('+%d days', self::DAYS));
    }

    /**
     * @param  list<int>  $leadMinutes  of every item in the cart
     */
    public function available(DateTimeImmutable $now, array $leadMinutes, OpeningPlan $plan): AvailableTimes
    {
        $ready = $now->modify(sprintf('+%d minutes', max([0, ...$leadMinutes])));
        $handover = $plan->afterPreparation(...$leadMinutes);
        $earliest = $handover->nextOpenMoment($ready);
        $end = $this->end($now);

        if ($earliest === null || $earliest >= $end) {
            return new AvailableTimes(false, null, []);
        }

        $slots = [];

        for ($slot = $this->roundUp($earliest); $slot < $end; $slot = $slot->modify(sprintf('+%d minutes', self::MINUTES))) {
            if ($handover->isOpenAt($slot)) {
                $slots[] = $slot;
            }
        }

        // As soon as possible means: the kitchen starts now and does not close before it is done.
        return new AvailableTimes($plan->isOpenThroughout($now, $ready), $earliest, $slots);
    }

    /** 12:00 stays 12:00; 12:00:01 and 12:20 become 12:30. */
    private function roundUp(DateTimeImmutable $moment): DateTimeImmutable
    {
        $minutes = (int) $moment->format('G') * 60 + (int) $moment->format('i');

        if ($moment > $moment->setTime(0, $minutes)) {
            $minutes++; // seconds
        }

        return $moment->setTime(0, intdiv($minutes + self::MINUTES - 1, self::MINUTES) * self::MINUTES);
    }
}
