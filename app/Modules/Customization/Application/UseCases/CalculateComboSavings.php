<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\UseCases;

use App\Modules\Customization\Application\Ports\PricingComboSource;
use App\Modules\Customization\Domain\Services\PricingEngine;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * "You save" of combos at the current prices, loaded once for all of them.
 */
final class CalculateComboSavings
{
    public function __construct(
        private readonly PricingComboSource $combos,
        private readonly PricingEngine $engine,
    ) {}

    /**
     * @param  list<int>  $comboIds
     * @return array<int, Money> an answer for every id: zero when nothing is saved, or when there is no such combo
     */
    public function handle(array $comboIds): array
    {
        $combos = $comboIds === [] ? [] : $this->combos->findMany($comboIds);
        $savings = [];

        foreach ($comboIds as $comboId) {
            // An empty combo has nothing to compare with: the engine answers zero.
            $savings[$comboId] = isset($combos[$comboId]) ? $this->engine->comboSavings($combos[$comboId]) : Money::zero();
        }

        return $savings;
    }
}
