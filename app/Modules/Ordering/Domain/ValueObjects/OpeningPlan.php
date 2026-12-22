<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

use DateTimeImmutable;

/**
 * When a branch is open in the next days, with real dates. Periods that touch become one:
 * a branch that is open around the clock has one long period.
 */
final readonly class OpeningPlan
{
    /**
     * @param  list<OpenPeriod>  $periods  in order, not touching
     */
    private function __construct(private array $periods) {}

    public static function of(OpenPeriod ...$periods): self
    {
        usort($periods, fn (OpenPeriod $a, OpenPeriod $b): int => $a->from <=> $b->from);
        $merged = [];

        foreach ($periods as $period) {
            $last = array_pop($merged);

            if ($last === null) {
                $merged[] = $period;
            } elseif ($period->from <= $last->to) {
                $merged[] = new OpenPeriod($last->from, max($last->to, $period->to));
            } else {
                array_push($merged, $last, $period);
            }
        }

        return new self($merged);
    }

    public static function alwaysClosed(): self
    {
        return new self([]);
    }

    /**
     * When food can be handed over: the kitchen starts at the opening, so the first moment of every
     * period is opening + lead time (owner-decided 2026-12-22). What takes longer than the whole
     * period was made before it, so it does not move the first moment.
     */
    public function afterPreparation(int ...$leadMinutes): self
    {
        return new self(array_map(function (OpenPeriod $period) use ($leadMinutes): OpenPeriod {
            $fitting = array_filter($leadMinutes, fn (int $minutes): bool => $minutes < $period->minutes());

            return new OpenPeriod($period->from->modify(sprintf('+%d minutes', max([0, ...$fitting]))), $period->to);
        }, $this->periods));
    }

    public function isOpenAt(DateTimeImmutable $moment): bool
    {
        return $this->periodAt($moment) !== null;
    }

    /** Open at both moments and never closed in between. */
    public function isOpenThroughout(DateTimeImmutable $from, DateTimeImmutable $to): bool
    {
        return $this->periodAt($from)?->contains($to) ?? false;
    }

    /** This moment when it is open, otherwise the next opening, or null when there is none in the plan. */
    public function nextOpenMoment(DateTimeImmutable $moment): ?DateTimeImmutable
    {
        foreach ($this->periods as $period) {
            if ($moment < $period->to) {
                return max($moment, $period->from);
            }
        }

        return null;
    }

    private function periodAt(DateTimeImmutable $moment): ?OpenPeriod
    {
        foreach ($this->periods as $period) {
            if ($period->contains($moment)) {
                return $period;
            }
        }

        return null;
    }
}
