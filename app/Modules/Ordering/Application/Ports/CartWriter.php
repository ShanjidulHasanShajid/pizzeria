<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Ports;

use App\Modules\Ordering\Domain\ValueObjects\LineChoice;

/**
 * Puts something into the cart of this visitor (Cart owns it).
 */
interface CartWriter
{
    /** At the price of this moment. Returns null, or why it was refused, written for the customer. */
    public function add(int $productId, LineChoice $choice, ?string $note, int $quantity): ?string;
}
