<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\DTOs;

final readonly class AddressIdInput
{
    public function __construct(
        public int $userId,
        public int $id,
    ) {}
}
