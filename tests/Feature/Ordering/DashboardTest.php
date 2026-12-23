<?php

declare(strict_types=1);

use App\Modules\Catalog\Infrastructure\Persistence\Models\Category as CategoryModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Customization\Domain\Entities\Option;
use App\Modules\Customization\Domain\Entities\OptionGroup;
use App\Modules\Customization\Domain\Repositories\OptionGroupRepository;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Tests\Unit\Ordering\Fakes\SampleOrder;

beforeEach(function (): void {
    $this->app->instance(Clock::class, FrozenClock::at('2026-11-26 12:10'));
    $this->orders = app(OrderRepository::class);
    $this->actingAs(User::factory()->admin()->create());
    $this->group = function (string $name, string $option, bool $isActive = true): void {
        $group = OptionGroup::create($name, $name, SortOrder::first());
        $soldOut = Option::withFlatPrice($option, Money::zero(), SortOrder::first());
        $soldOut->markSoldOut();
        $group->addOption($soldOut);
        $isActive ?: $group->deactivate();
        app(OptionGroupRepository::class)->save($group);
    };
});

it('shows the numbers of today, the week and what is open', function (): void {
    $this->orders->save(SampleOrder::placed('PZ-222222', '2026-11-26 09:00'));
    $this->orders->save(SampleOrder::placed('PZ-333333', '2026-11-26 10:00'));
    $this->orders->save(SampleOrder::placed('PZ-444444', '2026-11-20 10:00'));
    $this->orders->save(SampleOrder::placed('PZ-555555', '2026-11-10 10:00'));

    $this->get('/admin')
        ->assertOk()
        ->assertSeeInOrder(['Orders today', '2', 'Sales today', '৳2,760', 'Waiting for confirmation', '4', 'Sold out', '0'])
        ->assertSeeInOrder(['Sales of the last 7 days', 'Fri 20 Nov', '৳1,380', 'Wed 25 Nov', '৳0', 'Thu 26 Nov', '৳2,760'])
        ->assertSeeInOrder(['Open orders', 'Pending', '4', 'Confirmed', '0', 'Ready for pickup', '0'])
        ->assertSeeInOrder(['Best sellers, 7 days', 'Margherita', '6', 'Best sellers, 30 days', 'Margherita', '8'])
        ->assertSee('Everything is available.')
        ->assertDontSee('fake');
});

it('gives the chart seven days, today as the last one', function (): void {
    $this->orders->save(SampleOrder::placed('PZ-222222', '2026-11-26 09:00'));

    preg_match('/data-sales-chart="([^"]*)"/', (string) $this->get('/admin')->getContent(), $found);
    $days = json_decode(html_entity_decode($found[1]), true);

    expect($days)->toHaveCount(7)
        ->and($days[0])->toBe(['label' => 'Fri 20 Nov', 'orders' => 0, 'sales' => 0])
        ->and($days[6])->toBe(['label' => 'Thu 26 Nov', 'orders' => 1, 'sales' => 138_000]);
});

it('works in an empty shop', function (): void {
    $this->get('/admin')->assertOk()->assertSee('Nothing sold yet.')->assertSee('Everything is available.');
});

it('lists what is sold out, without what customers do not see', function (): void {
    ProductModel::factory()->for(CategoryModel::factory()->create(['is_active' => true]))->create(['name' => 'Cheesecake', 'is_published' => true, 'is_available' => false]);
    ($this->group)('Dips', 'Garlic mayo');
    ($this->group)('Old dips', 'Mustard', isActive: false);

    $this->get('/admin')
        ->assertSeeInOrder(['Products', 'Cheesecake', 'Change products', 'Options', 'Garlic mayo (Dips)', 'Change options'])
        ->assertDontSee('Mustard')->assertDontSee('Everything is available.');
});

it('shows staff the orders, but nothing about sales', function (): void {
    $this->orders->save(SampleOrder::placed('PZ-222222', '2026-11-26 09:00'));

    $this->actingAs(User::factory()->staff()->create())->get('/admin')
        ->assertOk()
        ->assertSeeInOrder(['Orders today', '1', 'Waiting for confirmation', '1', 'Cancelled orders are not counted.', 'Open orders', 'Pending', '1'])
        ->assertDontSee('Sales')->assertDontSee('Best sellers')->assertDontSee('Margherita')
        ->assertDontSee('৳')->assertDontSee('data-sales-chart')->assertDontSee('138000');
});

it('shows the sales to admins and super admins', function (string $role): void {
    $this->actingAs(User::factory()->state(['role' => UserRole::from($role)])->create())->get('/admin')
        ->assertOk()->assertSee('Sales today')->assertSee('data-sales-chart', false)->assertSee('Best sellers, 7 days');
})->with(['admin', 'super_admin']);

it('gives staff no link to the products, which they may not open', function (): void {
    ProductModel::factory()->for(CategoryModel::factory()->create(['is_active' => true]))->create(['name' => 'Cheesecake', 'is_published' => true, 'is_available' => false]);

    $this->actingAs(User::factory()->staff()->create())->get('/admin')
        ->assertOk()->assertSee('Cheesecake')->assertDontSee('Change products');
});
