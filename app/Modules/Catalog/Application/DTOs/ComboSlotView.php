<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

/**
 * One part of a combo to fill, such as "Pizzas, choose 2".
 */
final readonly class ComboSlotView
{
    /**
     * @param  int  $quantity  how many the customer picks; the same one twice is fine
     * @param  list<ComboChoiceView>  $choices  in display order; hidden and deleted items are left out, sold-out ones are marked
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $quantity,
        public array $choices,
    ) {}
}
