<?php

declare(strict_types=1);

namespace Tests\Unit\Ordering\Fakes;

use App\Modules\Ordering\Application\DTOs\AddressBook;
use App\Modules\Ordering\Application\Ports\SavedAddresses;

final class RecordingSavedAddresses implements SavedAddresses
{
    /** @var list<array{int, string, int}> */
    public array $added = [];

    public function of(int $userId): AddressBook
    {
        return AddressBook::none();
    }

    public function add(int $userId, string $address, int $zoneId): void
    {
        $this->added[] = [$userId, $address, $zoneId];
    }
}
