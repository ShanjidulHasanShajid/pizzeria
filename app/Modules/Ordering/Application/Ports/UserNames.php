<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Ports;

/**
 * Who is behind a user id (Identity owns the users).
 */
interface UserNames
{
    /**
     * Also of deleted users. An unknown id is left out.
     *
     * @param  list<int>  $ids
     * @return array<int, string> id => name
     */
    public function of(array $ids): array;
}
