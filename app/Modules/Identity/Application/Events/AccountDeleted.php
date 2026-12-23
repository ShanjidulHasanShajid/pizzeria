<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Events;

use App\Modules\Shared\Domain\Events\DomainEvent;
use DateTimeImmutable;

/**
 * A customer deleted the account. Modules that keep personal data of customers remove it now.
 */
final readonly class AccountDeleted extends DomainEvent
{
    public function __construct(public int $userId, DateTimeImmutable $occurredAt)
    {
        parent::__construct($occurredAt);
    }
}
