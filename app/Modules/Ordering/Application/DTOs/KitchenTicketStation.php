<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

final readonly class KitchenTicketStation
{
    /**
     * @param  list<KitchenTicketLine>  $lines
     */
    public function __construct(
        public string $name,
        public array $lines,
    ) {}
}
