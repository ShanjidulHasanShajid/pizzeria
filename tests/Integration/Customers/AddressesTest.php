<?php

declare(strict_types=1);

use App\Modules\Customers\Application\Queries\AddressQuery;
use App\Modules\Customers\Domain\Repositories\AddressRepository;
use App\Modules\Customers\Domain\ValueObjects\Address;
use App\Modules\Customers\Domain\ValueObjects\AddressDetails;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;

beforeEach(function (): void {
    $this->addresses = app(AddressRepository::class);
    [$this->one, $this->two] = User::factory()->count(2)->create()->modelKeys();
    $this->save = fn (int $userId, string $label): int => $this->addresses->save(
        Address::create($userId, AddressDetails::fromInput($label, "House 5\nRoad 11", 'Banani', null)),
    );
});

it('saves an address and gives back every field', function (): void {
    $id = ($this->save)($this->one, 'Home');

    expect($this->addresses->find($this->one, $id))->toEqual(
        Address::reconstitute($id, $this->one, AddressDetails::reconstitute('Home', "House 5\nRoad 11", 'Banani', null), false),
    );

    $this->addresses->save($this->addresses->find($this->one, $id)->change(AddressDetails::fromInput('Flat', 'House 6', '', null)));
    expect($this->addresses->ofCustomer($this->one))->toHaveCount(1)
        ->and($this->addresses->find($this->one, $id)->details->label)->toBe('Flat')
        ->and($this->addresses->find($this->one, $id)->details->area)->toBe('');
});

it('has one default per customer, and it comes first', function (): void {
    $home = ($this->save)($this->one, 'Home');
    $office = ($this->save)($this->one, 'Office');
    $theirs = ($this->save)($this->two, 'Theirs');

    foreach ([$office, $home] as $id) {
        $this->addresses->makeDefault($this->one, $id);
    }
    $this->addresses->makeDefault($this->two, $theirs);

    $labels = array_map(fn ($view): array => [$view->label, $view->isDefault], app(AddressQuery::class)->ofCustomer($this->one));
    expect($labels)->toBe([['Home', true], ['Office', false]])
        ->and($this->addresses->find($this->two, $theirs)->isDefault)->toBeTrue();
});

it('never touches the address of another customer', function (): void {
    $id = ($this->save)($this->one, 'Home');
    $this->addresses->makeDefault($this->two, $id);

    expect($this->addresses->find($this->two, $id))->toBeNull()
        ->and(app(AddressQuery::class)->find($this->two, $id))->toBeNull()
        ->and($this->addresses->find($this->one, $id)->isDefault)->toBeFalse();
});

it('soft deletes one, and forgets all of a customer for good', function (): void {
    $id = ($this->save)($this->one, 'Home');
    ($this->save)($this->one, 'Office');
    ($this->save)($this->two, 'Theirs');

    $this->addresses->delete($this->one, $id);
    expect($this->addresses->ofCustomer($this->one))->toHaveCount(1);
    $this->assertSoftDeleted('addresses', ['id' => $id]);

    $this->addresses->forceDeleteAll($this->one);
    $this->assertDatabaseCount('addresses', 1);
});
