<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\DTOs;

/**
 * A filled combo on its way into the cart: ids, a quantity and a note, never a price.
 */
final readonly class AddComboInput
{
    /**
     * @param  list<ComboPickInput>  $picks  an item that was picked twice is in here twice
     */
    public function __construct(
        public int $comboId,
        public array $picks,
        public int $quantity,
        public string $note,
    ) {}
}
