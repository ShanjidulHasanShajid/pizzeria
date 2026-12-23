<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Support;

use App\Modules\Ordering\Application\DTOs\Branch;
use App\Modules\Ordering\Application\DTOs\DeliveryZoneOption;
use App\Modules\Ordering\Domain\ValueObjects\AvailableTimes;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Presentation\Support\MoneyFormatter;
use DateTimeImmutable;

/**
 * The texts in the select boxes of the checkout.
 */
final class CheckoutLabels
{
    public const DAY = 'Y-m-d';

    public const SLOT = 'H:i';

    public function __construct(
        private readonly Clock $clock,
        private readonly MoneyFormatter $money,
    ) {}

    /**
     * @param  list<DeliveryZoneOption>  $zones
     * @return array<int, string> zone id => "Banani (delivery ৳80, minimum order ৳300)"
     */
    public function zones(array $zones): array
    {
        $labels = [];

        foreach ($zones as $zone) {
            $parts = [$zone->fee->isZero() ? 'free delivery' : 'delivery '.$this->money->format($zone->fee)];

            if (! $zone->minimumOrder->isZero()) {
                $parts[] = 'minimum order '.$this->money->format($zone->minimumOrder);
            }

            $labels[$zone->id] = $zone->name.' ('.implode(', ', $parts).')';
        }

        return $labels;
    }

    /**
     * @param  list<Branch>  $branches
     * @return array<int, string> branch id => "Gulshan branch, Road 11"
     */
    public function branches(array $branches): array
    {
        $labels = [];

        foreach ($branches as $branch) {
            $labels[$branch->id] = $branch->address === '' ? $branch->name : "{$branch->name}, {$branch->address}";
        }

        return $labels;
    }

    /**
     * The days that have at least one time.
     *
     * @return array<string, string> "2026-11-27" => "Tomorrow"
     */
    public function days(AvailableTimes $times): array
    {
        $labels = [];

        foreach ($times->slots as $slot) {
            $labels[$slot->format(self::DAY)] ??= $this->day($slot);
        }

        return $labels;
    }

    /**
     * @return array<string, string> "18:30" => "6:30 PM"
     */
    public function slots(AvailableTimes $times, string $day): array
    {
        $labels = [];

        foreach ($times->slots as $slot) {
            if ($slot->format(self::DAY) === $day) {
                $labels[$slot->format(self::SLOT)] = $slot->format('g:i A');
            }
        }

        return $labels;
    }

    /** "Today, 12:20 PM". */
    public function moment(DateTimeImmutable $moment): string
    {
        return $this->day($moment).', '.$moment->format('g:i A');
    }

    private function day(DateTimeImmutable $moment): string
    {
        $now = $this->clock->now();

        return match ($moment->format(self::DAY)) {
            $now->format(self::DAY) => 'Today',
            $now->modify('+1 day')->format(self::DAY) => 'Tomorrow',
            // Old orders in the admin need the year.
            default => $moment->format($moment->format('Y') === $now->format('Y') ? 'l, j F' : 'l, j F Y'),
        };
    }
}
