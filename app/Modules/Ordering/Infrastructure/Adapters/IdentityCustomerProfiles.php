<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Adapters;

use App\Modules\Identity\Application\Queries\UserQueries;
use App\Modules\Ordering\Application\DTOs\CustomerProfile;
use App\Modules\Ordering\Application\Ports\CustomerProfiles;

final class IdentityCustomerProfiles implements CustomerProfiles
{
    public function __construct(private readonly UserQueries $users) {}

    public function find(int $userId): ?CustomerProfile
    {
        $user = $this->users->find($userId);

        return $user === null ? null : new CustomerProfile($user->name, (string) $user->phone, $user->email);
    }
}
