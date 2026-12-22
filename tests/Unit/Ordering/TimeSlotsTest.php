<?php

declare(strict_types=1);

use App\Modules\Ordering\Domain\Services\TimeSlots;
use App\Modules\Ordering\Domain\ValueObjects\AvailableTimes;
use App\Modules\Ordering\Domain\ValueObjects\OpeningPlan;
use App\Modules\Ordering\Domain\ValueObjects\OpenPeriod;
use App\Modules\Ordering\Domain\ValueObjects\RequestedTime;
use App\Modules\Shared\Domain\Exceptions\InvalidValue;

/*
| 2026-11-26 is a Thursday. "Today and the next six days" ends on 2026-12-03 at midnight.
*/
function slotPlan(string $opens, string $closes): OpeningPlan
{
    $periods = [];

    // From the evening before until one day after the last one.
    for ($day = new DateTimeImmutable('2026-11-25'); $day < new DateTimeImmutable('2026-12-04'); $day = $day->modify('+1 day')) {
        $from = new DateTimeImmutable($day->format('Y-m-d').' '.$opens);
        $to = new DateTimeImmutable($day->format('Y-m-d').' '.$closes);
        $periods[] = new OpenPeriod($from, $to > $from ? $to : $to->modify('+1 day'));
    }

    return OpeningPlan::of(...$periods);
}

function slotTimes(string $now, int $leadMinutes, ?OpeningPlan $plan = null): AvailableTimes
{
    return (new TimeSlots)->available(new DateTimeImmutable($now), [$leadMinutes], $plan ?? slotPlan('11:00', '23:00'));
}

it('finds the earliest time and whether "as soon as possible" works', function (string $now, int $lead, bool $isAsap, string $earliest, string $firstSlot): void {
    $times = slotTimes($now, $lead);

    expect($times->isAsapPossible)->toBe($isAsap)
        ->and($times->earliest?->format('Y-m-d H:i:s'))->toBe($earliest)
        ->and($times->slots[0]->format('Y-m-d H:i:s'))->toBe($firstSlot);
})->with([
    'open' => ['2026-11-26 12:00', 20, true, '2026-11-26 12:20:00', '2026-11-26 12:30:00'],
    'exactly on a slot' => ['2026-11-26 12:10', 20, true, '2026-11-26 12:30:00', '2026-11-26 12:30:00'],
    'a second after a slot' => ['2026-11-26 12:10:01', 20, true, '2026-11-26 12:30:01', '2026-11-26 13:00:00'],
    'no lead time' => ['2026-11-26 12:00', 0, true, '2026-11-26 12:00:00', '2026-11-26 12:00:00'],
    'before opening' => ['2026-11-26 09:00', 20, false, '2026-11-26 11:20:00', '2026-11-26 11:30:00'],
    'ready exactly at closing' => ['2026-11-26 22:40', 20, false, '2026-11-27 11:20:00', '2026-11-27 11:30:00'],
    'ready just before closing' => ['2026-11-26 22:30', 20, true, '2026-11-26 22:50:00', '2026-11-27 11:30:00'],
    'after closing' => ['2026-11-26 23:30', 20, false, '2026-11-27 11:20:00', '2026-11-27 11:30:00'],
    'after closing, no lead time' => ['2026-11-26 23:30', 0, false, '2026-11-27 11:00:00', '2026-11-27 11:00:00'],
    'just after opening' => ['2026-11-26 11:05', 20, true, '2026-11-26 11:25:00', '2026-11-26 11:30:00'],
    'same day, 3 hours' => ['2026-11-26 12:00', 180, true, '2026-11-26 15:00:00', '2026-11-26 15:00:00'],
    'next day: open at both ends, closed in between' => ['2026-11-26 12:00', 1440, false, '2026-11-27 12:00:00', '2026-11-27 12:00:00'],
]);

it('offers every half hour of seven days', function (): void {
    $slots = slotTimes('2026-11-26 12:00', 20)->slots;

    // Today 12:30 to 22:30 are 21, then six days with 23 each (11:30 to 22:30).
    expect($slots)->toHaveCount(21 + 6 * 23)
        ->and(end($slots)->format('Y-m-d H:i'))->toBe('2026-12-02 22:30');
});

it('gives the kitchen its time after every opening, not only the next one', function (): void {
    $times = slotTimes('2026-11-26 12:00', 180);
    $first = [];

    foreach ($times->slots as $slot) {
        $first[$slot->format('Y-m-d')] ??= $slot->format('H:i');
    }

    expect(array_values($first))->toBe(['15:00', '14:00', '14:00', '14:00', '14:00', '14:00', '14:00']);
});

it('does not let an item that is made the day before delay the opening', function (): void {
    // The cake takes a day, the pizza 20 minutes: on Saturday the pizza decides.
    $times = (new TimeSlots)->available(new DateTimeImmutable('2026-11-26 12:00'), [1440, 20], slotPlan('11:00', '23:00'));
    $cakeOnly = slotTimes('2026-11-26 12:00', 1440);
    $onSaturday = fn (AvailableTimes $times): string => array_values(array_filter(
        $times->slots, fn (DateTimeImmutable $slot): bool => $slot->format('Y-m-d') === '2026-11-28',
    ))[0]->format('H:i');

    expect($times->slots[0]->format('Y-m-d H:i'))->toBe('2026-11-27 12:00')
        ->and($onSaturday($times))->toBe('11:30')
        ->and($onSaturday($cakeOnly))->toBe('11:00');
});

it('offers nothing when it takes too long or the branch never opens', function (): void {
    expect(slotTimes('2026-11-26 12:00', 10_080)->isEmpty())->toBeTrue()
        ->and(slotTimes('2026-11-26 12:00', 10_080)->earliest)->toBeNull()
        ->and(slotTimes('2026-11-26 12:00', 20, OpeningPlan::alwaysClosed())->isEmpty())->toBeTrue();
});

it('does not stop at midnight when the branch is open around the clock', function (): void {
    $times = slotTimes('2026-11-26 23:50', 20, slotPlan('00:00', '00:00'));

    expect($times->isAsapPossible)->toBeTrue()
        ->and($times->slots[0]->format('Y-m-d H:i'))->toBe('2026-11-27 00:30');
});

it('does not make the kitchen start again every midnight when the branch never closes', function (): void {
    $slots = slotTimes('2026-11-26 12:00', 180, slotPlan('00:00', '00:00'))->slots;

    // Today 15:00 to 23:30 are 18, then six full days.
    expect($slots)->toHaveCount(18 + 6 * 48);
});

it('knows a night that began yesterday', function (): void {
    $times = slotTimes('2026-11-26 01:30', 20, slotPlan('18:00', '02:00'));

    expect($times->isAsapPossible)->toBeTrue()
        ->and($times->earliest?->format('H:i'))->toBe('01:50')
        ->and($times->slots[0]->format('Y-m-d H:i'))->toBe('2026-11-26 18:30');
});

it('allows exactly what it offers', function (string $time, bool $isAllowed): void {
    $times = slotTimes('2026-11-26 12:00', 20);

    expect($times->allows(RequestedTime::atMoment(new DateTimeImmutable($time))))->toBe($isAllowed);
})->with([
    'a slot' => ['2026-11-26 18:30', true],
    'the last slot' => ['2026-12-02 22:30', true],
    'too early' => ['2026-11-26 12:00', false],
    'in the past' => ['2026-11-25 18:30', false],
    'between two slots' => ['2026-11-26 18:45', false],
    'at night' => ['2026-11-27 03:00', false],
    'at closing' => ['2026-11-26 23:00', false],
    'too far away' => ['2026-12-03 12:00', false],
]);

it('allows "as soon as possible" only when it is possible', function (): void {
    expect(slotTimes('2026-11-26 12:00', 20)->allows(RequestedTime::asap()))->toBeTrue()
        ->and(slotTimes('2026-11-26 09:00', 20)->allows(RequestedTime::asap()))->toBeFalse();
});

it('reads the chosen time of the form', function (string $input, ?string $expected): void {
    $time = RequestedTime::tryFrom($input, new DateTimeZone('Asia/Dhaka'));

    expect($time?->at()?->format('Y-m-d H:i:s T P') ?? ($time?->isAsap() ? 'asap' : null))->toBe($expected);
})->with([
    'a time' => ['2026-11-26 18:30', '2026-11-26 18:30:00 +06 +06:00'],
    'as soon as possible' => ['asap', 'asap'],
    'nothing' => ['', null],
    'words' => ['tonight', null],
    'a day that does not exist' => ['2026-02-30 18:30', null],
    'a time that does not exist' => ['2026-11-26 25:00', null],
    'with seconds' => ['2026-11-26 18:30:00', null],
    'another notation' => ['26/11/2026 18:30', null],
]);

it('needs an end after the start', function (): void {
    $noon = new DateTimeImmutable('2026-11-26 12:00');

    expect(fn () => new OpenPeriod($noon, $noon))->toThrow(InvalidValue::class);
});

it('sorts and joins periods, also when one is inside another', function (): void {
    $at = fn (string $time): DateTimeImmutable => new DateTimeImmutable("2026-11-26 {$time}");
    $plan = OpeningPlan::of(
        new OpenPeriod($at('18:00'), $at('20:00')),
        new OpenPeriod($at('10:00'), $at('15:00')),
        new OpenPeriod($at('11:00'), $at('12:00')),
        new OpenPeriod($at('15:00'), $at('16:00')),
    );

    expect($plan->isOpenThroughout($at('10:00'), $at('15:59')))->toBeTrue()
        ->and($plan->isOpenThroughout($at('10:00'), $at('16:00')))->toBeFalse()
        ->and($plan->isOpenAt($at('17:00')))->toBeFalse()
        ->and($plan->nextOpenMoment($at('17:00')))->toEqual($at('18:00'))
        ->and($plan->nextOpenMoment($at('19:00')))->toEqual($at('19:00'))
        ->and($plan->nextOpenMoment($at('20:00')))->toBeNull();
});
