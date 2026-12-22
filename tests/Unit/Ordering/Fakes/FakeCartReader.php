<?php

declare(strict_types=1);

namespace Tests\Unit\Ordering\Fakes;

use App\Modules\Ordering\Application\DTOs\CheckoutCart;
use App\Modules\Ordering\Application\DTOs\CheckoutCartLine;
use App\Modules\Ordering\Application\Ports\CartReader;

/**
 * A cart without a database.
 */
final class FakeCartReader implements CartReader
{
    /** @var list<CheckoutCartLine> */
    public array $lines = [];

    /** @var list<string> what was called, in order */
    public array $calls = [];

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    public function lock(): void
    {
        $this->calls[] = 'lock';
    }

    public function read(): CheckoutCart
    {
        $this->calls[] = 'read';

        return new CheckoutCart($this->lines);
    }

    public function clear(): void
    {
        $this->calls[] = 'clear';
        $this->lines = [];
    }
}
