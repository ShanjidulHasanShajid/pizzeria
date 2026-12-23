<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Queries;

use App\Modules\Catalog\Application\DTOs\ComboPricingFacts;

/**
 * What a combo is made of and what its parts cost, for the module that calculates prices.
 */
interface ComboPricingQuery
{
    /** Also for a combo that is not on the site yet. Null when it is deleted or not a combo. */
    public function facts(int $comboId): ?ComboPricingFacts;

    /**
     * Several at once, with the same number of database queries for 1 and for 30. Those without facts are left out.
     *
     * @param  list<int>  $comboIds
     * @return array<int, ComboPricingFacts> combo id => facts
     */
    public function factsFor(array $comboIds): array;
}
