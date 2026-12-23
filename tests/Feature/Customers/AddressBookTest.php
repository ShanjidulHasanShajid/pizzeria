<?php

declare(strict_types=1);

use App\Modules\Content\Domain\Repositories\LocationRepository;
use App\Modules\Content\Domain\ValueObjects\Location;
use App\Modules\Content\Domain\ValueObjects\LocationDetails;
use App\Modules\Content\Domain\ValueObjects\OpeningHours;
use App\Modules\Customers\Domain\Repositories\AddressRepository;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Domain\Entities\DeliveryZone;
use App\Modules\Ordering\Domain\Repositories\DeliveryZoneRepository;
use App\Modules\Ordering\Domain\ValueObjects\DeliveryZoneDetails;
use App\Modules\Ordering\Infrastructure\Persistence\Models\DeliveryZone as DeliveryZoneModel;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use Illuminate\Support\Facades\Cache;

beforeEach(function (): void {
    Cache::flush();
    $locationId = app(LocationRepository::class)->save(Location::create(
        LocationDetails::fromInput('Gulshan', 'Road 11', '', '16247', '', '', '', true), OpeningHours::alwaysClosed(), true, SortOrder::first(),
    ));
    $this->zoneId = app(DeliveryZoneRepository::class)->save(
        DeliveryZone::create(DeliveryZoneDetails::fromInput('Banani North', $locationId, '80', '300'), true, SortOrder::first()),
    );
    $this->actingAs($this->user = User::factory()->create());
    $this->addresses = app(AddressRepository::class);
    $this->form = fn (array $changes = []): array => [...['label' => 'Home', 'address' => "House 5\nRoad 11", 'area' => 'Banani', 'delivery_zone_id' => (string) $this->zoneId], ...$changes];
    $this->create = function (array $changes = []): int {
        $this->post('/account/addresses', ($this->form)($changes))->assertRedirect('/account/addresses');

        return max(array_map(fn ($address): int => (int) $address->id, $this->addresses->ofCustomer((int) auth()->id())));
    };
});

it('adds, shows, changes and deletes an address', function (): void {
    $this->get('/account/addresses')->assertOk()->assertSee('No addresses yet')->assertSee('noindex');
    $this->get('/account/addresses/create')->assertOk()->assertSee('Banani North')->assertSee('Make this my default address');

    $id = ($this->create)();
    $this->get('/account/addresses')->assertSeeInOrder(['Home', 'Default', 'House 5', 'Banani', 'Delivery zone: Banani North', 'Edit', 'Delete'])->assertDontSee('Make default');

    $this->get("/account/addresses/{$id}/edit")->assertOk()->assertSee('House 5')->assertSee('This is your default address.');
    $this->put("/account/addresses/{$id}", ($this->form)(['label' => 'Flat', 'delivery_zone_id' => '']))->assertRedirect('/account/addresses')->assertSessionHas('success');
    $this->get('/account/addresses')->assertSee('Flat')->assertSee('No delivery zone chosen');

    $this->delete("/account/addresses/{$id}")->assertRedirect('/account/addresses');
    $this->get('/account/addresses')->assertSee('No addresses yet');
});

it('changes the default address', function (): void {
    ($this->create)();
    $office = ($this->create)(['label' => 'Office']);

    $this->patch("/account/addresses/{$office}/default")->assertRedirect('/account/addresses');
    $this->get('/account')->assertOk()->assertSee('Office')->assertDontSee('House 6');
    expect($this->addresses->ofCustomer($this->user->id)[0]->id)->toBe($office);
});

it('shows a message at every wrong field, also for strange input', function (array $changes, string $field): void {
    $this->post('/account/addresses', ($this->form)($changes))->assertSessionHasErrors($field);
    $this->assertDatabaseCount('addresses', 0);
})->with([
    'no label' => [['label' => ''], 'label'],
    'no address' => [['address' => ' '], 'address'],
    'array as address' => [['address' => ['x']], 'address'],
    'unknown zone' => [['delivery_zone_id' => '999999'], 'delivery_zone_id'],
    'text as zone' => [['delivery_zone_id' => 'x'], 'delivery_zone_id'],
]);

it('does not offer or show a zone that is switched off', function (): void {
    $id = ($this->create)();
    DeliveryZoneModel::query()->update(['is_active' => false]);

    $this->get('/account/addresses')->assertOk()->assertSee('No delivery zone chosen')->assertDontSee('Banani North');
    $this->get("/account/addresses/{$id}/edit")->assertOk()->assertDontSee('Banani North');
});

it('answers 404 for the address of another customer', function (): void {
    $id = ($this->create)();
    $this->actingAs(User::factory()->create());

    $this->get('/account/addresses')->assertDontSee('House 5');
    $this->get("/account/addresses/{$id}/edit")->assertNotFound();
    $this->put("/account/addresses/{$id}", ($this->form)(['label' => 'Hacked']))->assertNotFound();
    $this->patch("/account/addresses/{$id}/default")->assertNotFound();
    $this->delete("/account/addresses/{$id}")->assertNotFound();
    expect($this->addresses->find($this->user->id, $id)->details->label)->toBe('Home');
});

it('ignores a user id in the form', function (): void {
    $other = User::factory()->create();
    ($this->create)(['user_id' => $other->id]);

    expect($this->addresses->ofCustomer($other->id))->toBe([])
        ->and($this->addresses->ofCustomer($this->user->id))->toHaveCount(1);
});
