<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Queries;

use App\Modules\Ordering\Application\DTOs\AdminOrderDetail;
use App\Modules\Ordering\Application\DTOs\AdminOrderFilter;
use App\Modules\Ordering\Application\DTOs\AdminOrderPage;
use App\Modules\Ordering\Application\DTOs\AdminOrderRow;
use App\Modules\Ordering\Application\DTOs\KitchenTicket;
use App\Modules\Ordering\Application\DTOs\NewOrders;
use App\Modules\Ordering\Application\Ports\UserNames;
use App\Modules\Ordering\Application\Queries\AdminOrderQuery;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Domain\ValueObjects\StatusChange;
use App\Modules\Ordering\Infrastructure\Persistence\Models\Order;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;

final class EloquentAdminOrderQuery implements AdminOrderQuery
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly UserNames $userNames,
    ) {}

    public function table(AdminOrderFilter $filter): AdminOrderPage
    {
        $query = $this->filtered($filter);

        if ($filter->status !== null) {
            $query->where('status', $filter->status);
        }

        $page = $query->orderByDesc('id')->paginate($filter->perPage, ['*'], 'page', $filter->page);

        return new AdminOrderPage(
            array_values($page->getCollection()->map(fn (Order $order): AdminOrderRow => $this->toRow($order))->all()),
            $page->total(),
            $page->currentPage(),
            $page->perPage(),
        );
    }

    public function countByStatus(AdminOrderFilter $filter): array
    {
        $found = $this->filtered($filter)->toBase()
            ->selectRaw('status, count(*) as orders')
            ->groupBy('status')
            ->pluck('orders', 'status');
        $counts = [];

        foreach (OrderStatus::cases() as $status) {
            $counts[$status->value] = (int) ($found[$status->value] ?? 0);
        }

        return $counts;
    }

    public function order(int $id): ?AdminOrderDetail
    {
        $order = $this->orders->find($id);

        if ($order === null) {
            return null;
        }

        $userIds = array_filter(array_map(fn (StatusChange $change): ?int => $change->changedBy, $order->history()), is_int(...));

        return AdminOrderDetail::fromOrder($order, $this->userNames->of(array_values($userIds)));
    }

    public function kitchenTicket(int $orderId): ?KitchenTicket
    {
        $order = $this->orders->find($orderId);

        return $order === null ? null : KitchenTicket::fromOrder($order);
    }

    public function newOrders(): NewOrders
    {
        return new NewOrders(
            Order::query()->where('status', OrderStatus::Pending)->count(),
            (int) Order::query()->max('id'),
        );
    }

    /**
     * Everything except the status, because the tabs count every status.
     *
     * @return Builder<Order>
     */
    private function filtered(AdminOrderFilter $filter): Builder
    {
        $query = Order::query();

        if ($filter->search !== '') {
            $this->search($query, $filter->search);
        }

        if ($filter->type !== null) {
            $query->where('type', $filter->type);
        }

        if ($filter->paymentStatus !== null) {
            $query->where('payment_status', $filter->paymentStatus);
        }

        if ($filter->locationId !== null) {
            $query->where('location_id', $filter->locationId);
        }

        if ($filter->userId !== null) {
            $query->where('user_id', $filter->userId);
        }

        if ($filter->from !== null) {
            $query->where('created_at', '>=', $filter->from->setTime(0, 0));
        }

        if ($filter->to !== null) {
            // Before the next day begins, so the last day counts until midnight.
            $query->where('created_at', '<', $filter->to->setTime(0, 0)->modify('+1 day'));
        }

        return $query;
    }

    /**
     * @param  Builder<Order>  $query
     */
    private function search(Builder $query, string $search): void
    {
        $number = OrderNumber::tryFrom($search)?->value() ?? $search;
        // "PZ-74" is no phone; without this check it would find every phone with 74 in it.
        $phone = preg_match('/^[\d\s+().-]+$/', $search) === 1 ? (string) preg_replace('/\D+/', '', $search) : '';
        $phone = PhoneNumber::tryFrom($search)?->value() ?? $phone;

        $query->where(function (Builder $either) use ($number, $phone): void {
            $either->where('order_number', 'like', $this->contains($number));

            if ($phone !== '') {
                $either->orWhere('customer_phone', 'like', $this->contains($phone));
            }
        });
    }

    /** % and _ are wildcards in LIKE; here they are normal characters. */
    private function contains(string $text): string
    {
        return '%'.addcslashes($text, '%_\\').'%';
    }

    private function toRow(Order $order): AdminOrderRow
    {
        return new AdminOrderRow(
            $order->id,
            $order->order_number,
            $order->created_at->toDateTimeImmutable(),
            $order->customer_name,
            $order->customer_phone,
            $order->type,
            $order->location_name,
            $order->zone_name,
            $order->scheduled_at?->toDateTimeImmutable(),
            Money::fromPoisha($order->total),
            $order->status,
            $order->payment_status,
        );
    }
}
