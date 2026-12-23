<?php

declare(strict_types=1);

namespace App\Modules\Cart\Application\DTOs;

/**
 * A combo the customer wants to add. Like AddStandardItemInput it has no price: the server owns prices.
 */
final readonly class AddComboToCartInput
{
    /**
     * @param  list<ComboPickInput>  $picks  an item that was picked twice is in here twice
     */
    public function __construct(
        public int $comboId,
        public array $picks,
        public ?string $note = null,
        public int $quantity = 1,
    ) {}
}
