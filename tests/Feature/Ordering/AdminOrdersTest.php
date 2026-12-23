<?php

declare(strict_types=1);

use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Presentation\Livewire\Admin\NewOrderAlert;
use App\Modules\Ordering\Presentation\Livewire\Admin\OrderList;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Livewire\Livewire;
use Tests\Unit\Ordering\Fakes\SampleOrder;

/*
| Thursday 12:10, somebody of the staff is logged in. The order is from 12:00.
*/
beforeEach(function (): void {
    $this->app->instance(Clock::class, FrozenClock::at('2026-11-26 12:10'));
    $this->orders = app(OrderRepository::class);
    $this->staff = User::factory()->staff()->create(['name' => 'Nusrat']);
    $this->actingAs($this->staff);
    $this->id = $this->orders->save(SampleOrder::placed());
    $this->url = "/admin/orders/{$this->id}";
    $this->change = fn (string $status, string $note = '') => $this->patch("{$this->url}/status", ['status' => $status, 'note' => $note]);
    $this->status = fn (): OrderStatus => $this->orders->find($this->id)->status();
});

describe('the list', function (): void {
    it('shows the orders and the number of each tab', function (): void {
        $this->get('/admin/orders')
            ->assertOk()
            ->assertSeeInOrder(['All (1)', 'Pending (1)', 'Confirmed (0)', 'PZ-7K4M2Q', 'Today, 12:00 PM', 'Rahim', '01712345678', 'As soon as possible', 'Delivery to Banani, Gulshan', '৳1,380', 'Unpaid', 'Pending']);
    });

    it('filters by the address and keeps the filters in the tabs', function (): void {
        $this->orders->save(SampleOrder::placed('PZ-333333', type: OrderType::Pickup));

        $this->get('/admin/orders?type=pickup&status=pending')
            ->assertOk()->assertSee('PZ-333333')->assertDontSee('PZ-7K4M2Q')->assertSee('Pending (1)')
            ->assertSee(e(route('admin.orders.index', ['status' => 'confirmed', 'type' => 'pickup'])), false);
        $this->get('/admin/orders?q=0199')->assertOk()->assertSee('No orders match your filters.');
    });

    it('survives nonsense in the address', function (): void {
        $this->get('/admin/orders?status[]=x&type=drone&from=yesterday&page=-1')->assertOk()->assertSee('PZ-7K4M2Q');
    });

    it('shows a new order when it loads itself again', function (): void {
        $list = Livewire::test(OrderList::class, ['query' => [], 'page' => 1])->assertDontSee('PZ-333333');
        $this->orders->save(SampleOrder::placed('PZ-333333'));

        $list->call('$refresh')->assertSee('PZ-333333')->assertSee('Pending (2)');
    });
});

describe('the alert', function (): void {
    it('counts the orders nobody has confirmed, on every admin page', function (): void {
        $this->get('/admin')->assertOk()->assertSee('1 new order');

        $alert = Livewire::test(NewOrderAlert::class)->assertSet('pending', 1)->assertSet('latestId', $this->id);
        $second = $this->orders->save(SampleOrder::placed('PZ-333333'));
        $alert->call('$refresh')->assertSet('pending', 2)->assertSet('latestId', $second)->assertSee('2 new orders');

        ($this->change)('confirmed');
        $alert->call('$refresh')->assertSet('pending', 1);
    });
});

describe('one order', function (): void {
    it('shows everything', function (): void {
        $this->get($this->url)
            ->assertOk()
            ->assertSeeInOrder(['Order PZ-7K4M2Q', 'Kitchen ticket', 'Only the staff can read it.', 'Confirm the order', 'Cancel the order'])
            ->assertSeeInOrder(['Rahim (guest)', '01712345678', 'rahim@example.com', 'As soon as possible', 'Gulshan', 'Road 11', 'Banani', 'Ring twice'])
            ->assertSeeInOrder(['2 × Margherita, Medium', '৳900', '৳450 each', 'Crust: Thin (+৳50)', 'Dips: Garlic', 'Note: less spicy', '1 × Fries, Large'])
            ->assertSeeInOrder(['Subtotal', '৳1,300', '৳80', '৳1,380', 'Cash on delivery, unpaid', 'History', 'Pending', 'Today, 12:00 PM, Guest'])
            ->assertSee('The customer can read this on the tracking page.');
    });

    it('is a 404 page when there is no such order', function (): void {
        $this->get('/admin/orders/424242')->assertNotFound();
        $this->get('/admin/orders/424242/kitchen-ticket')->assertNotFound();
        $this->patch('/admin/orders/424242/status', ['status' => 'confirmed'])->assertNotFound();
        $this->patch('/admin/orders/424242/cancel', ['reason' => 'x'])->assertNotFound();
    });
});

describe('the status', function (): void {
    it('goes all the way, with a row in the history for each step', function (): void {
        foreach (['confirmed', 'preparing', 'out_for_delivery', 'delivered'] as $status) {
            ($this->change)($status, "Note for {$status}")->assertRedirect($this->url)->assertSessionHas('success');
        }

        $this->get($this->url)
            ->assertSee('Cash on delivery, paid')
            ->assertSeeInOrder(['History', 'Confirmed', 'Today, 12:10 PM, Nusrat', 'Note for confirmed', 'Preparing', 'Out for delivery', 'Delivered', 'Note for delivered'])
            ->assertDontSee('Cancel the order')
            ->assertDontSee('Note (optional)');
        $this->assertDatabaseCount('order_status_histories', 5);
        $this->assertDatabaseHas('orders', ['id' => $this->id, 'payment_status' => 'paid']);
        $this->assertDatabaseHas('order_status_histories', ['to_status' => 'delivered', 'changed_by' => $this->staff->id]);
    });

    it('refuses a step that is not next', function (string $status): void {
        ($this->change)($status)->assertRedirect($this->url)->assertSessionHas('error');

        expect(($this->status)())->toBe(OrderStatus::Pending);
        $this->assertDatabaseCount('order_status_histories', 1);
    })->with(['the same' => 'pending', 'too far' => 'delivered', 'of a pickup' => 'ready_for_pickup', 'cancelled without a reason' => 'cancelled']);

    it('refuses the second click of two people', function (): void {
        ($this->change)('confirmed');
        ($this->change)('confirmed')->assertSessionHas('error', 'An order that is "Confirmed" cannot become "Confirmed". Maybe somebody else changed it a moment ago.');

        $this->assertDatabaseCount('order_status_histories', 2);
    });

    it('refuses an unknown status and a note that is too long', function (): void {
        ($this->change)('eaten')->assertSessionHasErrors('status');
        ($this->change)('confirmed', str_repeat('x', 501))->assertSessionHasErrors('note');

        expect(($this->status)())->toBe(OrderStatus::Pending);
    });
});

describe('cancelling', function (): void {
    it('needs a reason, and the customer can read it', function (): void {
        $this->patch("{$this->url}/cancel", ['reason' => '  '])->assertSessionHasErrors('reason');
        expect(($this->status)())->toBe(OrderStatus::Pending);

        $this->patch("{$this->url}/cancel", ['reason' => 'Out of dough'])->assertRedirect($this->url)->assertSessionHas('success', 'Order cancelled.');
        expect(($this->status)())->toBe(OrderStatus::Cancelled);

        $this->get($this->url)->assertSee('Out of dough')->assertDontSee('Keep the order');
        $this->post('/track-order', ['number' => 'PZ-7K4M2Q', 'phone' => '01712345678'])->assertSee('Out of dough');
    });

    it('is not possible any more at the end', function (): void {
        $this->patch("{$this->url}/cancel", ['reason' => 'Out of dough']);
        $this->patch("{$this->url}/cancel", ['reason' => 'Again'])->assertSessionHas('error');

        expect($this->orders->find($this->id)->cancelledReason())->toBe('Out of dough');
    });
});

it('prints a kitchen ticket by station, without phone, address and prices', function (): void {
    $this->get("{$this->url}/kitchen-ticket")
        ->assertOk()
        ->assertSeeInOrder(['PZ-7K4M2Q', 'Delivery', 'As soon as possible', 'Rahim', 'Ring twice', 'Oven', '2 × Margherita', 'Medium', 'Crust: Thin', 'less spicy', '1 × Beef Pie', 'Fryer', '1 × Fries'])
        ->assertDontSee('01712345678')->assertDontSee('Road 11')->assertDontSee('৳')->assertDontSee('CANCELLED');

    $this->patch("{$this->url}/cancel", ['reason' => 'Out of dough']);
    $this->get("{$this->url}/kitchen-ticket")->assertSee('CANCELLED');
});

it('is closed for customers and guests', function (): void {
    $this->actingAs(User::factory()->create());

    $this->get($this->url)->assertForbidden();
    $this->get("{$this->url}/kitchen-ticket")->assertForbidden();
    ($this->change)('confirmed')->assertForbidden();
    $this->patch("{$this->url}/cancel", ['reason' => 'x'])->assertForbidden();

    auth()->logout();
    $this->get($this->url)->assertRedirect('/login');
    ($this->change)('confirmed')->assertRedirect('/login');

    expect(($this->status)())->toBe(OrderStatus::Pending);
});

it('is closed for customers in the parts that load themselves again', function (string $component): void {
    $this->actingAs(User::factory()->create());

    Livewire::test($component)->assertForbidden();
})->with(['the list' => [OrderList::class], 'the alert' => [NewOrderAlert::class]]);
