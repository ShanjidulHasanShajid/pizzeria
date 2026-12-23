<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Ports;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * "You save" of a combo. Prices are calculated in one place only: the Customization module.
 */
interface ComboSavings
{
    /**
     * Several at once, always with the same number of database queries.
     *
     * @param  list<int>  $comboIds
     * @return array<int, Money> an answer for every id: zero when nothing is saved, or when there is no such combo
     */
    public function of(array $comboIds): array;
}
