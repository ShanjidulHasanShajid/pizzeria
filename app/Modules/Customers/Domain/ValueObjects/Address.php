<?php

declare(strict_types=1);

namespace App\Modules\Customers\Domain\ValueObjects;

/**
 * An address in the address book of one customer.
 */
final readonly class Address
{
    /** Enough for everybody, and nobody can fill the database. */
    public const MAX_PER_CUSTOMER = 10;

    private function __construct(
        public ?int $id,
        public int $userId,
        public AddressDetails $details,
        public bool $isDefault,
    ) {}

    /** It gets its id when it is saved. */
    public static function create(int $userId, AddressDetails $details): self
    {
        return new self(null, $userId, $details, false);
    }

    /** Rebuilds a saved address. Only the repository and tests call this. */
    public static function reconstitute(int $id, int $userId, AddressDetails $details, bool $isDefault): self
    {
        return new self($id, $userId, $details, $isDefault);
    }

    public function change(AddressDetails $details): self
    {
        return new self($this->id, $this->userId, $details, $this->isDefault);
    }
}
