<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\Enums\OrderStatus;
use DateTimeImmutable;

final readonly class AdminStatusChange
{
    /**
     * @param  string  $by  a name, "Guest" or "System"
     */
    public function __construct(
        public OrderStatus $status,
        public DateTimeImmutable $at,
        public string $by,
        public ?string $note,
    ) {}
}
