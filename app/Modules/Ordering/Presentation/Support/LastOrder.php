<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Support;

use App\Modules\Ordering\Application\DTOs\TrackOrderInput;
use Illuminate\Contracts\Session\Session;

/**
 * The order this visitor has just placed, in the session, for the success page.
 */
final class LastOrder
{
    private const KEY = 'last_order';

    public function __construct(private readonly Session $session) {}

    public function remember(string $number, string $phone): void
    {
        $this->session->put(self::KEY, ['number' => $number, 'phone' => $phone]);
    }

    /** Null when this visitor has placed none. */
    public function find(): ?TrackOrderInput
    {
        /** @var array{number: string, phone: string}|null $order */
        $order = $this->session->get(self::KEY);

        return $order === null ? null : new TrackOrderInput($order['number'], $order['phone']);
    }
}
