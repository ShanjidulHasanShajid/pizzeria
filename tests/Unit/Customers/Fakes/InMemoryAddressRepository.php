<?php

declare(strict_types=1);

namespace Tests\Unit\Customers\Fakes;

use App\Modules\Customers\Domain\Repositories\AddressRepository;
use App\Modules\Customers\Domain\ValueObjects\Address;

final class InMemoryAddressRepository implements AddressRepository
{
    /** @var array<int, Address> */
    public array $rows = [];

    public function ofCustomer(int $userId): array
    {
        $own = array_values(array_filter($this->rows, fn (Address $address): bool => $address->userId === $userId));
        usort($own, fn (Address $a, Address $b): int => [$b->isDefault, $b->id] <=> [$a->isDefault, $a->id]);

        return $own;
    }

    public function find(int $userId, int $id): ?Address
    {
        $address = $this->rows[$id] ?? null;

        return $address?->userId === $userId ? $address : null;
    }

    public function save(Address $address): int
    {
        $id = $address->id ?? max([0, ...array_keys($this->rows)]) + 1;
        $this->rows[$id] = Address::reconstitute($id, $address->userId, $address->details, $address->isDefault);

        return $id;
    }

    public function makeDefault(int $userId, int $id): void
    {
        foreach ($this->ofCustomer($userId) as $address) {
            $this->rows[(int) $address->id] = Address::reconstitute((int) $address->id, $userId, $address->details, $address->id === $id);
        }
    }

    public function delete(int $userId, int $id): void
    {
        unset($this->rows[$id]);
    }

    public function forceDeleteAll(int $userId): void
    {
        $this->rows = array_filter($this->rows, fn (Address $address): bool => $address->userId !== $userId);
    }
}
