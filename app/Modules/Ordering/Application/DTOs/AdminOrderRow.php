<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use App\Modules\Shared\Domain\ValueObjects\Money;
use DateTimeImmutable;

/**
 * An order in the list of the admin.
 */
final readonly class AdminOrderRow
{
    /**
     * @param  ?string  $zoneName  null for pickup
     * @param  ?DateTimeImmutable  $scheduledAt  null means as soon as possible
     */
    public function __construct(
        public int $id,
        public string $number,
        public DateTimeImmutable $placedAt,
        public string $customerName,
        public string $customerPhone,
        public OrderType $type,
        public string $locationName,
        public ?string $zoneName,
        public ?DateTimeImmutable $scheduledAt,
        public Money $total,
        public OrderStatus $status,
        public PaymentStatus $paymentStatus,
    ) {}
}
