<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\ValueObjects\LeadTime;
use App\Modules\Shared\Domain\Exceptions\InvalidValue;

it('labels the time with minutes and hours', function (): void {
    expect(LeadTime::ofMinutes(25)->label())->toBe('Ready in about 25 min')
        ->and(LeadTime::ofMinutes(120)->label())->toBe('Ready in about 2 h')
        ->and(LeadTime::ofMinutes(90)->label())->toBe('Ready in about 1 h 30 min');
});

it('has an item from stock ready now', function (): void {
    expect(LeadTime::fromStock()->minutes())->toBe(0)
        ->and(LeadTime::fromStock()->label())->toBe('Ready now');
});

it('allows 0 minutes to 4 hours', function (): void {
    expect(LeadTime::ofMinutes(240)->minutes())->toBe(240)
        ->and(fn () => LeadTime::ofMinutes(-1))->toThrow(InvalidValue::class)
        ->and(fn () => LeadTime::ofMinutes(241))->toThrow(InvalidValue::class);
});

it('compares by value', function (): void {
    expect(LeadTime::ofMinutes(0)->equals(LeadTime::fromStock()))->toBeTrue()
        ->and(LeadTime::ofMinutes(20)->equals(LeadTime::ofMinutes(25)))->toBeFalse();
});
