<?php

declare(strict_types=1);

use App\Modules\Customers\Application\DTOs\AddressIdInput;
use App\Modules\Customers\Application\DTOs\SaveAddressInput;
use App\Modules\Customers\Application\Ports\DeliveryZones;
use App\Modules\Customers\Application\Services\AddressInputReader;
use App\Modules\Customers\Application\UseCases\Addresses\AddAddress;
use App\Modules\Customers\Application\UseCases\Addresses\DeleteAddress;
use App\Modules\Customers\Application\UseCases\Addresses\SaveOrderAddress;
use App\Modules\Customers\Application\UseCases\Addresses\SetDefaultAddress;
use App\Modules\Customers\Application\UseCases\Addresses\UpdateAddress;
use App\Modules\Customers\Domain\ValueObjects\AddressDetails;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;
use Tests\Unit\Customers\Fakes\InMemoryAddressRepository;
use Tests\Unit\Identity\PassThroughTransactionManager;

/*
| Customer 1 and customer 2. We deliver to zone 7 (Banani) only.
*/
beforeEach(function (): void {
    $this->addresses = new InMemoryAddressRepository;
    $zones = new class implements DeliveryZones
    {
        public function names(): array
        {
            return [7 => 'Banani'];
        }
    };
    $dependencies = [$this->addresses, new AddressInputReader($zones), new PassThroughTransactionManager];
    $this->add = new AddAddress(...$dependencies);
    $this->update = new UpdateAddress(...$dependencies);
    $this->saveFromOrder = new SaveOrderAddress($this->addresses, $zones, $this->add);
    $this->setDefault = new SetDefaultAddress($this->addresses, new PassThroughTransactionManager);
    $this->delete = new DeleteAddress($this->addresses, new PassThroughTransactionManager);

    $this->input = fn (string $label = 'Home', ?int $id = null, int $userId = 1, string $address = 'House 5', string $area = '', ?int $zoneId = 7, bool $makeDefault = false) => new SaveAddressInput($id, $userId, $label, $address, $area, $zoneId, $makeDefault);
    $this->labels = fn (int $userId = 1): array => array_map(fn ($address): string => $address->details->label.($address->isDefault ? '*' : ''), $this->addresses->ofCustomer($userId));
    $this->errors = function (SaveAddressInput $input): array {
        try {
            $this->add->handle($input);
        } catch (ValidationFailed $failure) {
            return $failure->errors();
        }

        return [];
    };
});

it('makes the first address the default, and the next ones only when asked', function (): void {
    $this->add->handle(($this->input)('Home'));
    $this->add->handle(($this->input)('Office'));
    expect(($this->labels)())->toBe(['Home*', 'Office']);

    $this->add->handle(($this->input)('Parents', makeDefault: true));
    expect(($this->labels)())->toBe(['Parents*', 'Office', 'Home']);
});

it('cleans the texts and keeps the lines of the address', function (): void {
    $id = $this->add->handle(($this->input)("  My \n home ", address: " House 5\r\nRoad 11 ", area: '', zoneId: null));
    $details = $this->addresses->find(1, $id)->details;

    expect($details->label)->toBe('My home')
        ->and($details->address)->toBe("House 5\nRoad 11")
        ->and($details->zoneId)->toBeNull();
});

it('reports all wrong fields together', function (): void {
    expect(($this->errors)(($this->input)(' ', address: '', area: str_repeat('a', 101))))->toBe([
        'label' => ['This field is required.'],
        'address' => ['This field is required.'],
        'area' => ['Use at most 100 characters.'],
    ])->and($this->addresses->rows)->toBe([]);
});

it('takes only a zone we deliver to', function (): void {
    expect(($this->errors)(($this->input)(zoneId: 8)))->toHaveKey('delivery_zone_id');
});

it('stops at 10 addresses per customer', function (): void {
    for ($i = 1; $i <= 10; $i++) {
        $this->add->handle(($this->input)("Place {$i}"));
    }

    expect(($this->errors)(($this->input)('One more')))->toBe(['label' => ['You can save at most 10 addresses. Delete one first.']])
        ->and(($this->errors)(($this->input)('Other customer', userId: 2)))->toBe([]);
});

it('changes an address and keeps the default', function (): void {
    $id = $this->add->handle(($this->input)('Home'));
    $this->update->handle(($this->input)('Flat', id: $id));

    expect(($this->labels)())->toBe(['Flat*']);
});

it('passes the default on when it is deleted', function (): void {
    $home = $this->add->handle(($this->input)('Home'));
    $this->add->handle(($this->input)('Office'));
    $parents = $this->add->handle(($this->input)('Parents'));

    $this->delete->handle(new AddressIdInput(1, $home));
    expect(($this->labels)())->toBe(['Parents*', 'Office']);

    $this->delete->handle(new AddressIdInput(1, $parents));
    expect(($this->labels)())->toBe(['Office*']);
});

it('saves the address of an order under the name of its zone, and only once', function (): void {
    $this->add->handle(($this->input)('Home', address: 'House 5', area: 'Banani'));

    $this->saveFromOrder->handle(($this->input)('', address: "House 5\r\nBanani ")); // the same as "Home"
    expect(($this->labels)())->toBe(['Home*']);

    $this->saveFromOrder->handle(($this->input)('', address: 'House 9'));
    $this->saveFromOrder->handle(($this->input)('', address: 'House 9'));
    expect(($this->labels)())->toBe(['Home*', 'Banani']);
});

it('makes one text for an order, and leaves out an area that does not fit', function (): void {
    $long = str_repeat('a', 495);

    expect(AddressDetails::fromInput('Home', 'House 5', '', null)->forOrder())->toBe('House 5')
        ->and(AddressDetails::fromInput('Home', 'House 5', 'Banani', null)->forOrder())->toBe("House 5\nBanani")
        ->and(AddressDetails::fromInput('Home', $long, 'Banani', null)->forOrder())->toBe($long);
});

it('does not find the address of another customer', function (): void {
    $id = $this->add->handle(($this->input)('Home'));
    $this->add->handle(($this->input)('Theirs', userId: 2));

    expect(fn () => $this->update->handle(($this->input)('Hacked', id: $id, userId: 2)))->toThrow(EntityNotFound::class)
        ->and(fn () => $this->setDefault->handle(new AddressIdInput(2, $id)))->toThrow(EntityNotFound::class)
        ->and(fn () => $this->delete->handle(new AddressIdInput(2, $id)))->toThrow(EntityNotFound::class)
        ->and(($this->labels)())->toBe(['Home*'])
        ->and(($this->labels)(2))->toBe(['Theirs*']);
});
