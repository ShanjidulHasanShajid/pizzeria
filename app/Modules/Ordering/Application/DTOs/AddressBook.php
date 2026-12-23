<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

/**
 * What the checkout knows about the saved addresses of a customer.
 */
final readonly class AddressBook
{
    /**
     * @param  list<SavedAddress>  $addresses  the default one first
     * @param  bool  $hasRoom  one more can be saved
     */
    public function __construct(
        public array $addresses,
        public bool $hasRoom,
    ) {}

    /** For guests: nothing saved, and nowhere to save. */
    public static function none(): self
    {
        return new self([], false);
    }

    public function find(string $id): ?SavedAddress
    {
        foreach ($this->addresses as $address) {
            if ((string) $address->id === $id) {
                return $address;
            }
        }

        return null;
    }
}
