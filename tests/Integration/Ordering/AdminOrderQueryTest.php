<?php

declare(strict_types=1);

use App\Modules\Content\Domain\Repositories\LocationRepository;
use App\Modules\Content\Domain\ValueObjects\Location;
use App\Modules\Content\Domain\ValueObjects\LocationDetails;
use App\Modules\Content\Domain\ValueObjects\OpeningHours;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Application\DTOs\AdminOrderFilter;
use App\Modules\Ordering\Application\DTOs\AdminOrderRow;
use App\Modules\Ordering\Application\DTOs\AdminStatusChange;
use App\Modules\Ordering\Application\Queries\AdminOrderQuery;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Infrastructure\Persistence\Models\Order as OrderModel;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use Illuminate\Support\Facades\DB;
use Tests\Unit\Ordering\Fakes\SampleOrder;

beforeEach(function (): void {
    $this->orders = app(OrderRepository::class);
    $this->query = app(AdminOrderQuery::class);
    $this->later = new DateTimeImmutable('2026-11-26 13:00', new DateTimeZone('Asia/Dhaka'));
    /** @return list<string> the numbers that are found */
    $this->numbers = fn (AdminOrderFilter $filter): array => array_map(fn (AdminOrderRow $row): string => $row->number, $this->query->table($filter)->items);
});

describe('the list', function (): void {
    beforeEach(function (): void {
        $this->locationId = app(LocationRepository::class)->save(Location::create(
            LocationDetails::fromInput('Gulshan', 'Road 11', '', '16247', '', '', '', true), OpeningHours::alwaysClosed(), true, SortOrder::first(),
        ));
        $this->orders->save(SampleOrder::placed('PZ-222222', '2026-11-24 23:59:59', phone: '01812345678'));
        $this->orders->save(SampleOrder::placed('PZ-333333', '2026-11-25 00:00:00', OrderType::Pickup, locationId: $this->locationId));
        $confirmed = $this->orders->find($this->orders->save(SampleOrder::placed('PZ-7K4M2Q', '2026-11-26 12:00')));
        $confirmed->changeStatus(OrderStatus::Confirmed, '', null, $this->later);
        $this->orders->save($confirmed);
    });

    it('shows the newest first, with what the staff needs', function (): void {
        $page = $this->query->table(new AdminOrderFilter);
        $row = $page->items[0];

        expect($page->total)->toBe(3)
            ->and(($this->numbers)(new AdminOrderFilter))->toBe(['PZ-7K4M2Q', 'PZ-333333', 'PZ-222222'])
            ->and($row->customerName)->toBe('Rahim')
            ->and($row->customerPhone)->toBe('01712345678')
            ->and($row->zoneName)->toBe('Banani')
            ->and($row->scheduledAt)->toBeNull()
            ->and($row->total->poisha())->toBe(138_000)
            ->and($row->placedAt->format('Y-m-d H:i'))->toBe('2026-11-26 12:00');
    });

    it('has pages', function (): void {
        $page = $this->query->table(new AdminOrderFilter(page: 2, perPage: 2));

        expect($page->total)->toBe(3)
            ->and($page->items)->toHaveCount(1)
            ->and($page->items[0]->number)->toBe('PZ-222222');
    });

    it('filters', function (AdminOrderFilter $filter, array $numbers): void {
        expect(($this->numbers)($filter))->toBe($numbers);
    })->with([
        'status' => [new AdminOrderFilter(status: OrderStatus::Confirmed), ['PZ-7K4M2Q']],
        'type' => [new AdminOrderFilter(type: OrderType::Pickup), ['PZ-333333']],
        'unpaid' => [new AdminOrderFilter(paymentStatus: PaymentStatus::Unpaid), ['PZ-7K4M2Q', 'PZ-333333', 'PZ-222222']],
        'paid' => [new AdminOrderFilter(paymentStatus: PaymentStatus::Paid), []],
        'from, including the first second' => [new AdminOrderFilter(from: new DateTimeImmutable('2026-11-25')), ['PZ-7K4M2Q', 'PZ-333333']],
        'to, including the last second' => [new AdminOrderFilter(to: new DateTimeImmutable('2026-11-24')), ['PZ-222222']],
        'one day' => [new AdminOrderFilter(from: new DateTimeImmutable('2026-11-25'), to: new DateTimeImmutable('2026-11-25')), ['PZ-333333']],
        'number as people type it' => [new AdminOrderFilter('7k4m2q'), ['PZ-7K4M2Q']],
        'part of a number' => [new AdminOrderFilter('pz-7k'), ['PZ-7K4M2Q']],
        'phone as people type it' => [new AdminOrderFilter('+880 1812-345678'), ['PZ-222222']],
        'part of a phone' => [new AdminOrderFilter('01812'), ['PZ-222222']],
        'a number is not searched in phones' => [new AdminOrderFilter('PZ-18'), []],
        'a wildcard is a normal character' => [new AdminOrderFilter('%'), []],
    ]);

    it('filters by branch', function (): void {
        expect(($this->numbers)(new AdminOrderFilter(locationId: $this->locationId)))->toBe(['PZ-333333']);
    });

    it('filters by account', function (): void {
        $userId = User::factory()->create()->id;
        $this->orders->save(SampleOrder::placed('PZ-444444', userId: $userId));

        expect(($this->numbers)(new AdminOrderFilter(userId: $userId)))->toBe(['PZ-444444']);
    });

    it('counts every status, with the other filters but not with its own', function (): void {
        $counts = $this->query->countByStatus(new AdminOrderFilter(status: OrderStatus::Confirmed, from: new DateTimeImmutable('2026-11-25')));

        expect($counts)->toBe([
            'pending' => 1, 'confirmed' => 1, 'preparing' => 0, 'out_for_delivery' => 0, 'ready_for_pickup' => 0, 'delivered' => 0, 'cancelled' => 0,
        ]);
    });

    it('knows how many orders are new and which is the newest', function (): void {
        $new = $this->query->newOrders();

        expect($new->pending)->toBe(2)
            ->and($new->latestId)->toBe((int) OrderModel::query()->max('id'));
    });
});

it('counts nothing without orders', function (): void {
    expect($this->query->newOrders()->pending)->toBe(0)
        ->and($this->query->newOrders()->latestId)->toBe(0)
        ->and($this->query->table(new AdminOrderFilter)->items)->toBe([]);
});

describe('one order', function (): void {
    it('names everybody in the history', function (): void {
        $customer = User::factory()->create(['name' => 'Rahim Khan']);
        $staff = User::factory()->staff()->create(['name' => 'Nusrat']);
        $order = $this->orders->find($this->orders->save(SampleOrder::placed(userId: $customer->id)));
        $order->changeStatus(OrderStatus::Confirmed, 'Called back', $staff->id, $this->later);
        $order->changeStatus(OrderStatus::Preparing, '', null, $this->later);
        $id = $this->orders->save($order);
        $staff->delete();

        $detail = $this->query->order($id);

        expect(array_map(fn (AdminStatusChange $change): string => $change->by, $detail->history))->toBe(['Rahim Khan', 'Nusrat', 'System'])
            ->and($detail->history[1]->note)->toBe('Called back')
            ->and($detail->isGuest)->toBeFalse()
            ->and($detail->nextStatus)->toBe(OrderStatus::OutForDelivery)
            ->and($detail->canBeCancelled)->toBeTrue()
            ->and($detail->lines)->toHaveCount(3)
            ->and($detail->lines[0]->options[0]->price->poisha())->toBe(5_000);
    });

    it('calls a guest a guest, and has no next step at the end', function (): void {
        $order = $this->orders->find($this->orders->save(SampleOrder::placed()));
        $order->cancel('Out of dough', null, $this->later);
        $detail = $this->query->order($this->orders->save($order));

        expect($detail->history[0]->by)->toBe('Guest')
            ->and($detail->isGuest)->toBeTrue()
            ->and($detail->nextStatus)->toBeNull()
            ->and($detail->canBeCancelled)->toBeFalse()
            ->and($detail->cancelledReason)->toBe('Out of dough');
    });

    it('gives the kitchen ticket', function (): void {
        $id = $this->orders->save(SampleOrder::placed());

        expect($this->query->kitchenTicket($id)?->stations)->toHaveCount(2);
    });

    it('finds nothing with an unknown id', function (): void {
        expect($this->query->order(424242))->toBeNull()
            ->and($this->query->kitchenTicket(424242))->toBeNull()
            ->and($this->orders->findAndLock(424242))->toBeNull();
    });

    it('locks an order for changing it', function (): void {
        $id = $this->orders->save(SampleOrder::placed());
        DB::enableQueryLog();

        expect($this->orders->findAndLock($id)?->id())->toBe($id)
            ->and(DB::getQueryLog()[0]['query'])->toEndWith('for update');
    });
});
