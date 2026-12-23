<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\Ports;

use App\Modules\Customization\Domain\ValueObjects\PricingCombo;

/**
 * Where the pricing engine's combo facts come from. See PricingProductSource.
 */
interface PricingComboSource
{
    /** Null when there is no such combo, or it is deleted. */
    public function find(int $comboId): ?PricingCombo;

    /**
     * Several at once. What is not a combo, or deleted, is left out.
     *
     * @param  list<int>  $comboIds
     * @return array<int, PricingCombo> combo id => combo
     */
    public function findMany(array $comboIds): array;
}
