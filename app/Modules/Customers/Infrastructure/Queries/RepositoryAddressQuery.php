<?php

declare(strict_types=1);

namespace App\Modules\Customers\Infrastructure\Queries;

use App\Modules\Customers\Application\DTOs\AddressView;
use App\Modules\Customers\Application\Ports\DeliveryZones;
use App\Modules\Customers\Application\Queries\AddressQuery;
use App\Modules\Customers\Domain\Repositories\AddressRepository;
use App\Modules\Customers\Domain\ValueObjects\Address;

final class RepositoryAddressQuery implements AddressQuery
{
    public function __construct(
        private readonly AddressRepository $addresses,
        private readonly DeliveryZones $zones,
    ) {}

    public function ofCustomer(int $userId): array
    {
        $addresses = $this->addresses->ofCustomer($userId);
        $zones = $addresses === [] ? [] : $this->zones->names();

        return array_map(fn (Address $address): AddressView => $this->toView($address, $zones), $addresses);
    }

    public function find(int $userId, int $id): ?AddressView
    {
        $address = $this->addresses->find($userId, $id);

        return $address === null ? null : $this->toView($address, $this->zones->names());
    }

    /**
     * @param  array<int, string>  $zones
     */
    private function toView(Address $address, array $zones): AddressView
    {
        $details = $address->details;
        $zoneName = $zones[$details->zoneId ?? 0] ?? null;

        return new AddressView(
            (int) $address->id,
            $details->label,
            $details->address,
            $details->area,
            $zoneName === null ? null : $details->zoneId,
            $zoneName,
            $address->isDefault,
            $details->forOrder(),
        );
    }
}
