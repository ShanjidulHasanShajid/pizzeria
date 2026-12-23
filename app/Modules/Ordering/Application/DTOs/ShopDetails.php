<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

/**
 * Who sells: the head of an invoice. An empty text means "not filled in".
 */
final readonly class ShopDetails
{
    public function __construct(
        public string $name,
        public string $address,
        public string $phone,
        public string $email,
    ) {}
}
