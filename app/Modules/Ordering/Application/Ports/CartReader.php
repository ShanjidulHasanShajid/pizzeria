<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Ports;

use App\Modules\Ordering\Application\DTOs\CheckoutCart;

/**
 * The cart of this visitor (Cart owns it).
 */
interface CartReader
{
    /** Cheap: no prices, at most one query. */
    public function isEmpty(): bool;

    /**
     * Another checkout of the same visitor waits until our transaction is over. Call it first in the transaction.
     */
    public function lock(): void;

    /** Priced at this moment; without a cart it is empty. */
    public function read(): CheckoutCart;

    /** Takes everything out, in the transaction that is running. */
    public function clear(): void;
}
