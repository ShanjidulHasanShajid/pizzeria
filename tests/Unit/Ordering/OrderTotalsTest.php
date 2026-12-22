<?php

declare(strict_types=1);

use App\Modules\Ordering\Domain\Services\VatCalculator;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use App\Modules\Ordering\Domain\ValueObjects\VatRule;
use App\Modules\Shared\Domain\Exceptions\InvalidValue;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Percentage;

it('finds the VAT', function (int $poisha, string $percent, bool $isIncluded, int $vat): void {
    $rule = new VatRule(Percentage::fromString($percent), $isIncluded);

    expect((new VatCalculator)->vat(Money::fromPoisha($poisha), $rule)->poisha())->toBe($vat);
})->with([
    'inside, 15 of 115 taka' => [11_500, '15', true, 1_500],
    'inside, 5 percent' => [105_00, '5', true, 500],
    'inside, rounded up' => [100, '15', true, 13], // 13.04
    'inside, a half rounds up' => [3, '100', true, 2], // 1.5
    'inside, zero percent' => [90_000, '0', true, 0],
    'inside, nothing' => [0, '15', true, 0],
    'on top, 15 of 100 taka' => [10_000, '15', false, 1_500],
    'on top, a half rounds up' => [10, '5', false, 1], // 0.5
    'on top, zero percent' => [90_000, '0', false, 0],
    'inside, a large amount' => [4_000_000_000, '15', true, 521_739_130],
]);

it('adds up the order', function (): void {
    $totals = OrderTotals::of(Money::fromTaka(1020), Money::fromTaka(100), Money::fromTaka(80), Money::fromTaka(120), true);

    expect($totals->total->poisha())->toBe(100_000)
        ->and($totals->isVatIncluded())->toBeTrue();
});

it('adds VAT only when the prices do not include it', function (): void {
    $totals = OrderTotals::of(Money::fromTaka(1000), Money::zero(), Money::fromTaka(80), Money::fromTaka(150), false);

    expect($totals->total->poisha())->toBe(123_000)
        ->and($totals->isVatIncluded())->toBeFalse();
});

it('refuses a discount above the subtotal', function (): void {
    expect(fn () => OrderTotals::of(Money::fromTaka(100), Money::fromTaka(101), Money::fromTaka(80), Money::zero(), true))->toThrow(InvalidValue::class);
});

it('can be free', function (): void {
    expect(OrderTotals::of(Money::fromTaka(100), Money::fromTaka(100), Money::zero(), Money::zero(), true)->total->isZero())->toBeTrue();
});
