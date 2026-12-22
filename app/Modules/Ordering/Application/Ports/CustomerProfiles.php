<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Ports;

use App\Modules\Ordering\Application\DTOs\CustomerProfile;

/**
 * What the account of a customer already knows (Identity owns it).
 */
interface CustomerProfiles
{
    public function find(int $userId): ?CustomerProfile;
}
