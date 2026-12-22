<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

/**
 * Fills in the contact fields of the checkout. The customer can still change them.
 */
final readonly class CustomerProfile
{
    /**
     * @param  string  $phone  empty when the account has none
     */
    public function __construct(
        public string $name,
        public string $phone,
        public string $email,
    ) {}
}
