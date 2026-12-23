<?php

declare(strict_types=1);

namespace Tests\Unit\Customization\Fakes;

use App\Modules\Customization\Application\Ports\PricingComboSource;
use App\Modules\Customization\Domain\ValueObjects\PricingCombo;

/**
 * Combo facts in an array, instead of the Catalog module.
 */
final class InMemoryPricingComboSource implements PricingComboSource
{
    /** @var array<int, PricingCombo> */
    private array $combos = [];

    public function add(PricingCombo $combo): void
    {
        $this->combos[$combo->id()] = $combo;
    }

    public function find(int $comboId): ?PricingCombo
    {
        return $this->combos[$comboId] ?? null;
    }

    public function findMany(array $comboIds): array
    {
        return array_intersect_key($this->combos, array_flip($comboIds));
    }
}
