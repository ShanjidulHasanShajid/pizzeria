<?php

declare(strict_types=1);

use App\Modules\Ordering\Application\DTOs\TrackedOrder;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use App\Modules\Ordering\Presentation\Support\CheckoutLabels;
use App\Modules\Ordering\Presentation\Support\OrderTimeline;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use App\Modules\Shared\Presentation\Support\MoneyFormatter;

/**
 * "pending done, confirmed current": the steps of an order that went this way, one minute per step.
 */
function timelineOf(OrderType $type, OrderStatus ...$way): string
{
    $reachedAt = [];

    foreach ($way as $minute => $status) {
        $reachedAt[$status->value] = new DateTimeImmutable("2026-11-26 12:0{$minute}", new DateTimeZone('Asia/Dhaka'));
    }

    $zero = Money::zero();
    $order = new TrackedOrder(
        'PZ-222222', $type, $way[count($way) - 1], $reachedAt['pending'], null, 'Rahim', 'Gulshan', null, null, null, [],
        OrderTotals::of($zero, $zero, $zero, $zero, true), PaymentMethod::CashOnDelivery, PaymentStatus::Unpaid, $reachedAt, null, null,
    );
    $timeline = new OrderTimeline(new CheckoutLabels(FrozenClock::at('2026-11-26 13:00'), new MoneyFormatter));

    return implode(', ', array_map(
        fn (array $step): string => trim("{$step['label']} {$step['state']} ".str_replace('Today, ', '', (string) $step['at'])),
        $timeline->steps($order),
    ));
}

it('shows what is done, where the order is and what comes', function (): void {
    expect(timelineOf(OrderType::Delivery, OrderStatus::Pending))
        ->toBe('Pending current 12:00 PM, Confirmed to-come, Preparing to-come, Out for delivery to-come, Delivered to-come')
        ->and(timelineOf(OrderType::Pickup, OrderStatus::Pending, OrderStatus::Confirmed))
        ->toBe('Pending done 12:00 PM, Confirmed current 12:01 PM, Preparing to-come, Ready for pickup to-come, Picked up to-come');
});

it('shows a finished order as done', function (): void {
    expect(timelineOf(OrderType::Delivery, OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::OutForDelivery, OrderStatus::Delivered))
        ->toBe('Pending done 12:00 PM, Confirmed done 12:01 PM, Preparing done 12:02 PM, Out for delivery done 12:03 PM, Delivered done 12:04 PM');
});

it('shows only the steps a cancelled order really took', function (): void {
    expect(timelineOf(OrderType::Delivery, OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Cancelled))
        ->toBe('Pending done 12:00 PM, Confirmed done 12:01 PM, Cancelled done 12:02 PM');
});
