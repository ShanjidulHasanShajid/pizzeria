<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Support;

use App\Modules\Ordering\Application\DTOs\AdminOrderFilter;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use DateTimeImmutable;

/**
 * Turns the address of the orders page (?status=pending&from=2026-12-22) into a filter.
 * Whatever makes no sense is ignored.
 */
final class OrderListFilter
{
    /** The names in the address. */
    public const FIELDS = ['status', 'q', 'type', 'payment', 'location', 'from', 'to'];

    public const ALL = 'all';

    /**
     * @param  array<string, string>  $query
     */
    public static function fromQuery(array $query, int $page): AdminOrderFilter
    {
        $location = $query['location'] ?? '';

        return new AdminOrderFilter(
            search: trim($query['q'] ?? ''),
            status: OrderStatus::tryFrom($query['status'] ?? ''),
            type: OrderType::tryFrom($query['type'] ?? ''),
            paymentStatus: PaymentStatus::tryFrom($query['payment'] ?? ''),
            locationId: ctype_digit($location) ? (int) $location : null,
            from: self::day($query['from'] ?? ''),
            to: self::day($query['to'] ?? ''),
            page: max(1, $page),
        );
    }

    /**
     * @param  array<string, int>  $counts  status value => number of orders
     * @return array<string, array{label: string, count: int}> value in the address => tab
     */
    public static function tabs(array $counts): array
    {
        $tabs = [self::ALL => ['label' => 'All', 'count' => array_sum($counts)]];

        foreach (OrderStatus::cases() as $status) {
            // "Delivered" stands for "Picked up" too.
            $tabs[$status->value] = ['label' => $status->label(OrderType::Delivery), 'count' => $counts[$status->value] ?? 0];
        }

        return $tabs;
    }

    private static function day(string $text): ?DateTimeImmutable
    {
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $text);

        // PHP turns 2026-02-31 into the 3rd of March; that was not meant.
        return $day === false || $day->format('Y-m-d') !== $text ? null : $day;
    }
}
