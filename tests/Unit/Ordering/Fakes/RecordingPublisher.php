<?php

declare(strict_types=1);

namespace Tests\Unit\Ordering\Fakes;

use App\Modules\Shared\Application\Ports\EventPublisher;
use App\Modules\Shared\Domain\Events\DomainEvent;

final class RecordingPublisher implements EventPublisher
{
    /** @var list<DomainEvent> */
    public array $events = [];

    public function publish(DomainEvent ...$events): void
    {
        array_push($this->events, ...$events);
    }
}
