<?php

declare(strict_types=1);

use App\Modules\Ordering\Application\DTOs\CancelOrderInput;
use App\Modules\Ordering\Application\DTOs\ChangeOrderStatusInput;
use App\Modules\Ordering\Application\UseCases\Orders\CancelOrder;
use App\Modules\Ordering\Application\UseCases\Orders\ChangeOrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Events\OrderCancelled;
use App\Modules\Ordering\Domain\Events\OrderStatusChanged;
use App\Modules\Ordering\Domain\Exceptions\InvalidStatusChange;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Tests\Unit\Identity\PassThroughTransactionManager;
use Tests\Unit\Ordering\Fakes\InMemoryOrderRepository;
use Tests\Unit\Ordering\Fakes\RecordingPublisher;
use Tests\Unit\Ordering\Fakes\SampleOrder;

beforeEach(function (): void {
    $this->orders = new InMemoryOrderRepository;
    $this->publisher = new RecordingPublisher;
    $order = SampleOrder::placed();
    $order->releaseEvents();
    $this->id = $this->orders->save($order);
    $parts = [$this->orders, new PassThroughTransactionManager, $this->publisher, FrozenClock::at('2026-11-26 12:10')];

    $this->change = fn (OrderStatus $status, string $note = '', ?int $id = null) => (new ChangeOrderStatus(...$parts))->handle(new ChangeOrderStatusInput($id ?? $this->id, $status, $note, 3));
    $this->cancel = fn (string $reason, ?int $id = null) => (new CancelOrder(...$parts))->handle(new CancelOrderInput($id ?? $this->id, $reason, 3));
});

it('takes the next step and records who, when and why', function (): void {
    ($this->change)(OrderStatus::Confirmed, 'Called back');

    $order = $this->orders->find($this->id);
    $row = $order->history()[1];

    expect($order->status())->toBe(OrderStatus::Confirmed)
        ->and($row->note)->toBe('Called back')
        ->and($row->changedBy)->toBe(3)
        ->and($row->at->format('H:i'))->toBe('12:10')
        ->and($this->publisher->events)->toHaveCount(1)
        ->and($this->publisher->events[0])->toBeInstanceOf(OrderStatusChanged::class);
});

it('refuses the second of two equal clicks', function (): void {
    ($this->change)(OrderStatus::Confirmed);

    expect(fn () => ($this->change)(OrderStatus::Confirmed))->toThrow(InvalidStatusChange::class)
        ->and($this->orders->find($this->id)->history())->toHaveCount(2)
        ->and($this->publisher->events)->toHaveCount(1);
});

it('cancels with a reason', function (): void {
    ($this->cancel)('Out of dough');

    $order = $this->orders->find($this->id);

    expect($order->status())->toBe(OrderStatus::Cancelled)
        ->and($order->cancelledReason())->toBe('Out of dough')
        ->and($order->history()[1]->changedBy)->toBe(3)
        ->and($this->publisher->events[0])->toBeInstanceOf(OrderCancelled::class);
});

it('does not cancel without a reason', function (): void {
    expect(fn () => ($this->cancel)('  '))->toThrow(ValidationFailed::class)
        ->and($this->orders->find($this->id)->status())->toBe(OrderStatus::Pending)
        ->and($this->publisher->events)->toBe([]);
});

it('knows no order with an unknown id', function (): void {
    expect(fn () => ($this->change)(OrderStatus::Confirmed, '', 99))->toThrow(EntityNotFound::class)
        ->and(fn () => ($this->cancel)('Out of dough', 99))->toThrow(EntityNotFound::class);
});
