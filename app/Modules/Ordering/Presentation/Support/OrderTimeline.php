<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Support;

use App\Modules\Ordering\Application\DTOs\TrackedOrder;
use App\Modules\Ordering\Domain\Enums\OrderStatus;

/**
 * The steps of an order for the timeline: what is done, where it is now, what comes.
 */
final class OrderTimeline
{
    public const DONE = 'done';

    public const CURRENT = 'current';

    public const TO_COME = 'to-come';

    public function __construct(private readonly CheckoutLabels $labels) {}

    /**
     * @return list<array{label: string, state: string, at: ?string}> "at" is a text such as "Today, 12:20 PM"
     */
    public function steps(TrackedOrder $order): array
    {
        $steps = [];

        foreach ($this->way($order) as $status) {
            $reachedAt = $order->reachedAt[$status->value] ?? null;

            $steps[] = [
                'label' => $status->label($order->type),
                'state' => match (true) {
                    // The last step is not "going on", it is done.
                    $status === $order->status && ! $status->isFinal() => self::CURRENT,
                    $reachedAt !== null => self::DONE,
                    default => self::TO_COME,
                },
                'at' => $reachedAt === null ? null : $this->labels->moment($reachedAt),
            ];
        }

        return $steps;
    }

    /**
     * The normal way to the end, or for a cancelled order the way it really went.
     *
     * @return list<OrderStatus>
     */
    private function way(TrackedOrder $order): array
    {
        $way = [];

        for ($status = OrderStatus::Pending; $status !== null; $status = $status->next($order->type)) {
            if ($order->status !== OrderStatus::Cancelled || isset($order->reachedAt[$status->value])) {
                $way[] = $status;
            }
        }

        return $order->status === OrderStatus::Cancelled ? [...$way, OrderStatus::Cancelled] : $way;
    }
}
