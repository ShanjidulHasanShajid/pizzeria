<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\DTOs;

/**
 * A combo with everything that was picked for it: ids and a quantity, never a price.
 */
final readonly class QuoteComboInput
{
    /**
     * @param  list<ComboPickInput>  $picks  an item that was picked twice is in here twice
     */
    public function __construct(
        public int $comboId,
        public array $picks,
        public int $quantity,
    ) {}
}
