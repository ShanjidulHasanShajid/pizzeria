<?php

declare(strict_types=1);

use App\Modules\Ordering\Application\DTOs\AdminOrderFilter;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use App\Modules\Ordering\Presentation\Support\OrderActions;
use App\Modules\Ordering\Presentation\Support\OrderListFilter;

it('reads the filters from the address', function (): void {
    $filter = OrderListFilter::fromQuery([
        'status' => 'pending', 'q' => ' PZ-7 ', 'type' => 'pickup', 'payment' => 'unpaid', 'location' => '4', 'from' => '2026-12-01', 'to' => '2026-12-22',
    ], 3);

    expect($filter)->toEqual(new AdminOrderFilter(
        'PZ-7', OrderStatus::Pending, OrderType::Pickup, PaymentStatus::Unpaid, 4, new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2026-12-22'), 3,
    ));
});

it('ignores what makes no sense', function (): void {
    expect(OrderListFilter::fromQuery([
        'status' => 'all', 'type' => 'drone', 'payment' => '', 'location' => '-1', 'from' => '2026-02-31', 'to' => 'tomorrow',
    ], -5))->toEqual(new AdminOrderFilter);
});

it('has a tab for all orders and for every status', function (): void {
    $tabs = OrderListFilter::tabs(['pending' => 2, 'delivered' => 5]);

    expect($tabs)->toHaveCount(8)
        ->and($tabs['all'])->toBe(['label' => 'All', 'count' => 7])
        ->and($tabs['pending'])->toBe(['label' => 'Pending', 'count' => 2])
        ->and($tabs['cancelled'])->toBe(['label' => 'Cancelled', 'count' => 0]);
});

it('names the last step by the kind of order', function (): void {
    expect(OrderActions::label(OrderStatus::Delivered, OrderType::Delivery))->toBe('Mark as delivered')
        ->and(OrderActions::label(OrderStatus::Delivered, OrderType::Pickup))->toBe('Mark as picked up');
});
