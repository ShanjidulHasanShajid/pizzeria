<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

/**
 * What somebody typed into the tracking form.
 */
final readonly class TrackOrderInput
{
    public function __construct(
        public string $number,
        public string $phone,
    ) {}
}
