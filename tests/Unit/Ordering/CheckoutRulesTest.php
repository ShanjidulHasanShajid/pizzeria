<?php

declare(strict_types=1);

use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Services\CheckoutRules;
use App\Modules\Ordering\Domain\ValueObjects\AvailableTimes;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutFacts;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutProblem;
use App\Modules\Ordering\Domain\ValueObjects\DeliveryZoneDetails;
use App\Modules\Ordering\Domain\ValueObjects\RequestedTime;
use App\Modules\Ordering\Domain\ValueObjects\ServingBranch;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * A delivery that can be placed, with changes. 500 taka in the cart; the zone asks for 300.
 *
 * @param  array<string, mixed>  $changes
 * @return list<CheckoutProblem>
 */
function checkoutProblems(array $changes = []): array
{
    return (new CheckoutRules)->problems(new CheckoutFacts(...[
        'isStoreOpen' => true,
        'isCartEmpty' => false,
        'hasUnavailableLines' => false,
        'subtotal' => Money::fromTaka(500),
        'type' => OrderType::Delivery,
        'branch' => new ServingBranch(1, 'Gulshan branch', true, true),
        'zone' => DeliveryZoneDetails::fromInput('Banani', 1, '80', '300'),
        'isZoneActive' => true,
        'times' => new AvailableTimes(true, new DateTimeImmutable('2026-11-26 12:20'), [new DateTimeImmutable('2026-11-26 12:30')]),
        'time' => RequestedTime::asap(),
        ...$changes,
    ]));
}

/**
 * The fields with a problem; a missing choice is marked with "?".
 *
 * @param  array<string, mixed>  $changes
 * @return list<string>
 */
function checkoutFields(array $changes): array
{
    return array_map(fn (CheckoutProblem $problem): string => $problem->field.($problem->isMissingChoice ? '?' : ''), checkoutProblems($changes));
}

it('finds no problem in a good order', function (array $changes): void {
    expect(checkoutProblems($changes))->toBe([]);
})->with([
    'delivery' => fn (): array => [],
    'delivery at a time' => fn (): array => ['time' => RequestedTime::atMoment(new DateTimeImmutable('2026-11-26 12:30'))],
    'exactly the minimum' => fn (): array => ['subtotal' => Money::fromTaka(300)],
    'pickup' => fn (): array => ['type' => OrderType::Pickup, 'zone' => null, 'isZoneActive' => false],
    'pickup below the minimum of a zone' => fn (): array => ['type' => OrderType::Pickup, 'subtotal' => Money::fromTaka(50)],
    'delivery from a branch without pickup' => fn (): array => ['branch' => new ServingBranch(1, 'Gulshan branch', true, false)],
]);

it('finds the problem', function (array $changes, array $fields): void {
    expect(checkoutFields($changes))->toBe($fields);
})->with([
    'store closed' => fn (): array => [['isStoreOpen' => false], ['store']],
    'empty cart' => fn (): array => [['isCartEmpty' => true, 'subtotal' => Money::zero()], ['cart']],
    'a line is gone' => fn (): array => [['hasUnavailableLines' => true], ['cart']],
    'no zone chosen' => fn (): array => [['zone' => null, 'branch' => null, 'times' => null, 'time' => null], ['delivery_zone_id?']],
    'zone switched off' => fn (): array => [['isZoneActive' => false], ['delivery_zone_id']],
    'branch of the zone switched off' => fn (): array => [['branch' => new ServingBranch(1, 'Gulshan branch', false, true)], ['delivery_zone_id']],
    'branch of the zone deleted' => fn (): array => [['branch' => null, 'times' => null], ['delivery_zone_id']],
    'one poisha below the minimum' => fn (): array => [['subtotal' => Money::fromPoisha(29_999)], ['minimum']],
    'no branch chosen' => fn (): array => [['type' => OrderType::Pickup, 'branch' => null, 'times' => null], ['location_id?']],
    'no pickup there' => fn (): array => [['type' => OrderType::Pickup, 'branch' => new ServingBranch(1, 'Gulshan branch', true, false)], ['location_id']],
    'pickup branch switched off' => fn (): array => [['type' => OrderType::Pickup, 'branch' => new ServingBranch(1, 'Gulshan branch', false, true), 'times' => new AvailableTimes(false, null, [])], ['location_id']],
    'no time chosen' => fn (): array => [['time' => null], ['time?']],
    'no time possible' => fn (): array => [['times' => new AvailableTimes(false, null, [])], ['time']],
    'not now' => fn (): array => [['times' => new AvailableTimes(false, null, [new DateTimeImmutable('2026-11-26 18:00')])], ['time']],
    'a time that is gone' => fn (): array => [['time' => RequestedTime::atMoment(new DateTimeImmutable('2026-11-26 12:00'))], ['time']],
    'several' => fn (): array => [['isStoreOpen' => false, 'hasUnavailableLines' => true, 'subtotal' => Money::fromTaka(100), 'time' => null], ['store', 'cart', 'minimum', 'time?']],
]);

it('says how much is missing', function (): void {
    expect(checkoutProblems(['subtotal' => Money::fromPoisha(24_950)])[0]->message)
        ->toBe('The minimum order for Banani is ৳300. Add items for ৳50.50 more.');
});
