<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\Queries;

use App\Modules\Customization\Application\DTOs\ComboConfiguration;

interface ComboConfigurationQuery
{
    /** What can be chosen in this combo, or null when customers cannot see it. Always the same number of queries. */
    public function forCombo(int $comboId): ?ComboConfiguration;
}
