<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Adapters;

use App\Modules\Ordering\Application\Ports\OrderNumberGenerator;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Infrastructure\Persistence\Models\Order;
use RuntimeException;

/**
 * Six random characters. With 480 million numbers a number that is taken is rare, and then the
 * next try helps. If two orders get the same one at the same moment, the unique index refuses the second.
 */
final class RandomOrderNumberGenerator implements OrderNumberGenerator
{
    private const TRIES = 10;

    public function next(): OrderNumber
    {
        for ($try = 0; $try < self::TRIES; $try++) {
            $number = $this->random();

            if (! Order::query()->where('order_number', $number->value())->exists()) {
                return $number;
            }
        }

        throw new RuntimeException('No free order number was found.');
    }

    private function random(): OrderNumber
    {
        $code = '';

        for ($position = 0; $position < OrderNumber::CODE_LENGTH; $position++) {
            // random_int cannot be guessed; rand() and mt_rand() can.
            $code .= OrderNumber::ALPHABET[random_int(0, strlen(OrderNumber::ALPHABET) - 1)];
        }

        return OrderNumber::fromString($code);
    }
}
