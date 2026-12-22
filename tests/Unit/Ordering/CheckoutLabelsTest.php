<?php

declare(strict_types=1);

use App\Modules\Ordering\Application\DTOs\Branch;
use App\Modules\Ordering\Application\DTOs\DeliveryZoneOption;
use App\Modules\Ordering\Domain\ValueObjects\AvailableTimes;
use App\Modules\Ordering\Presentation\Support\CheckoutLabels;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use App\Modules\Shared\Presentation\Support\MoneyFormatter;

beforeEach(function (): void {
    $this->labels = new CheckoutLabels(FrozenClock::at('2026-11-26 12:00'), new MoneyFormatter);
    $at = fn (string $time): DateTimeImmutable => new DateTimeImmutable($time, new DateTimeZone('Asia/Dhaka'));
    $this->times = new AvailableTimes(true, $at('2026-11-26 12:20'), [
        $at('2026-11-26 12:30'), $at('2026-11-26 13:00'), $at('2026-11-27 11:30'), $at('2026-11-28 00:30'),
    ]);
});

it('names a zone with its fee and its minimum', function (string $fee, string $minimum, string $expected): void {
    $zone = new DeliveryZoneOption(7, 'Banani', Money::fromTaka($fee), Money::fromTaka($minimum));

    expect($this->labels->zones([$zone]))->toBe([7 => $expected]);
})->with([
    ['80', '300', 'Banani (delivery ৳80, minimum order ৳300)'],
    ['80.50', '0', 'Banani (delivery ৳80.50)'],
    ['0', '0', 'Banani (free delivery)'],
]);

it('names a branch with its address when there is one', function (): void {
    expect($this->labels->branches([new Branch(1, 'Gulshan', true, true, 'Road 11'), new Branch(2, 'Uttara', true, true)]))
        ->toBe([1 => 'Gulshan, Road 11', 2 => 'Uttara']);
});

it('lists every day once, with words for the near ones', function (): void {
    expect($this->labels->days($this->times))
        ->toBe(['2026-11-26' => 'Today', '2026-11-27' => 'Tomorrow', '2026-11-28' => 'Saturday, 28 November']);
});

it('lists the times of one day', function (): void {
    expect($this->labels->slots($this->times, '2026-11-26'))->toBe(['12:30' => '12:30 PM', '13:00' => '1:00 PM'])
        ->and($this->labels->slots($this->times, '2026-11-28'))->toBe(['00:30' => '12:30 AM'])
        ->and($this->labels->slots($this->times, 'nonsense'))->toBe([]);
});

it('writes a moment', function (): void {
    expect($this->labels->moment($this->times->slots[2]))->toBe('Tomorrow, 11:30 AM');
});
