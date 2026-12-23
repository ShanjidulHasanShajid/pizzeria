<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Ports;

use App\Modules\Ordering\Domain\ValueObjects\LineChoice;
use App\Modules\Ordering\Domain\ValueObjects\OrderComboItem;

/**
 * Puts something into the cart of this visitor (Cart owns it).
 */
interface CartWriter
{
    /** At the price of this moment. Returns null, or why it was refused, written for the customer. */
    public function add(int $productId, LineChoice $choice, ?string $note, int $quantity): ?string;

    /**
     * The same for a combo with the items of an old order.
     *
     * @param  list<OrderComboItem>  $items
     */
    public function addCombo(int $comboId, array $items, ?string $note, int $quantity): ?string;
}
