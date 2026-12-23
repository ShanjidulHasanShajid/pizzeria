<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Adapters;

use App\Modules\Identity\Application\Queries\UserQueries;
use App\Modules\Ordering\Application\Ports\UserNames;

final class IdentityUserNames implements UserNames
{
    public function __construct(private readonly UserQueries $users) {}

    public function of(array $ids): array
    {
        $names = [];

        // One query each: an order has very few people in its history.
        foreach (array_unique($ids) as $id) {
            $user = $this->users->find($id);

            if ($user !== null) {
                $names[$id] = $user->name;
            }
        }

        return $names;
    }
}
