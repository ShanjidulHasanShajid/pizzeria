<?php

declare(strict_types=1);

use App\Modules\Ordering\Application\DTOs\BestSeller;
use App\Modules\Ordering\Application\DTOs\DaySales;
use App\Modules\Ordering\Application\Queries\SalesQuery;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Infrastructure\Persistence\Models\OrderLine;
use Tests\Unit\Ordering\Fakes\SampleOrder;

/*
| Today is Thursday, 26 November, 12:10. One sample order is 2 Margherita, 1 Fries and 1 Beef Pie:
| ৳1,380 with delivery, ৳1,300 as a pickup.
*/
beforeEach(function (): void {
    $this->orders = app(OrderRepository::class);
    $this->today = new DateTimeImmutable('2026-11-26 12:10', new DateTimeZone('Asia/Dhaka'));
    $this->perDay = fn (int $days): array => array_map(
        fn (DaySales $day): array => [$day->day->format('Y-m-d'), $day->orders, $day->sales->poisha()],
        app(SalesQuery::class)->perDay($this->today, $days),
    );
    $this->bestSellers = fn (int $days, int $limit = 5): array => array_map(
        fn (BestSeller $product): array => [$product->productName, $product->quantity],
        app(SalesQuery::class)->bestSellers($this->today, $days, $limit),
    );
});

it('adds up every day, from midnight to midnight, and shows days without an order', function (): void {
    $this->orders->save(SampleOrder::placed('PZ-222222', '2026-11-23 23:59:59'));
    $this->orders->save(SampleOrder::placed('PZ-333333', '2026-11-24 00:00:00'));
    $this->orders->save(SampleOrder::placed('PZ-444444', '2026-11-26 00:00:00'));
    $this->orders->save(SampleOrder::placed('PZ-555555', '2026-11-26 23:59:59', OrderType::Pickup));
    $this->orders->save(SampleOrder::placed('PZ-666666', '2026-11-27 00:00:00'));

    expect(($this->perDay)(3))->toBe([['2026-11-24', 1, 138_000], ['2026-11-25', 0, 0], ['2026-11-26', 2, 268_000]]);
});

it('does not count cancelled orders', function (): void {
    $order = $this->orders->find($this->orders->save(SampleOrder::placed()));
    $order->cancel('Out of dough', null, $this->today);
    $this->orders->save($order);

    expect(($this->perDay)(1))->toBe([['2026-11-26', 0, 0]])
        ->and(($this->bestSellers)(7))->toBe([]);
});

it('counts pieces for the best sellers, the most first, then by name', function (): void {
    $this->orders->save(SampleOrder::placed('PZ-222222', '2026-11-26 10:00'));
    $this->orders->save(SampleOrder::placed('PZ-333333', '2026-11-20 10:00'));

    expect(($this->bestSellers)(7))->toBe([['Margherita', 4], ['Beef Pie', 2], ['Fries', 2]])
        ->and(($this->bestSellers)(7, 1))->toBe([['Margherita', 4]]);
});

it('looks only at the days it was asked for', function (): void {
    $this->orders->save(SampleOrder::placed('PZ-222222', '2026-11-19 23:59:59'));

    expect(($this->bestSellers)(7))->toBe([])
        ->and(($this->bestSellers)(30))->toHaveCount(3);
});

it('keeps the name a product had when it was ordered', function (): void {
    $this->orders->save(SampleOrder::placed('PZ-222222'));
    $this->orders->save(SampleOrder::placed('PZ-333333'));
    OrderLine::query()->where('product_name', 'Fries')->first()->update(['product_name' => 'Big Fries']);

    expect(($this->bestSellers)(7))->toContain(['Big Fries', 1], ['Fries', 1]);
});
