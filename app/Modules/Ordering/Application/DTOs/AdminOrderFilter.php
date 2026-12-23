<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use DateTimeImmutable;

/**
 * What the staff looks for. Null and '' mean "do not filter by this".
 */
final readonly class AdminOrderFilter
{
    /**
     * @param  string  $search  an order number or a phone, also a part of it
     * @param  ?DateTimeImmutable  $from  the first day of ordering
     * @param  ?DateTimeImmutable  $to  the last day of ordering, included
     * @param  ?int  $userId  only orders of this account
     */
    public function __construct(
        public string $search = '',
        public ?OrderStatus $status = null,
        public ?OrderType $type = null,
        public ?PaymentStatus $paymentStatus = null,
        public ?int $locationId = null,
        public ?DateTimeImmutable $from = null,
        public ?DateTimeImmutable $to = null,
        public int $page = 1,
        public int $perPage = 25,
        public ?int $userId = null,
    ) {}
}
