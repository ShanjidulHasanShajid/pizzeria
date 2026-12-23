<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Queries;

use App\Modules\Ordering\Application\DTOs\BestSeller;
use App\Modules\Ordering\Application\DTOs\DaySales;
use App\Modules\Ordering\Application\Queries\SalesQuery;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Infrastructure\Persistence\Models\Order;
use App\Modules\Ordering\Infrastructure\Persistence\Models\OrderLine;
use App\Modules\Shared\Domain\ValueObjects\Money;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;

final class EloquentSalesQuery implements SalesQuery
{
    public function perDay(DateTimeImmutable $lastDay, int $days): array
    {
        $found = $this->sold($lastDay, $days)->toBase()
            ->selectRaw('date(created_at) as day, count(*) as orders, sum(total) as sales')
            ->groupBy('day')
            ->get()
            ->keyBy('day');
        $result = [];

        // The database knows only days with orders; the others are 0.
        for ($day = $this->firstDay($lastDay, $days); $day <= $lastDay; $day = $day->modify('+1 day')) {
            $row = $found->get($day->format('Y-m-d'));
            $result[] = new DaySales($day, (int) ($row->orders ?? 0), Money::fromPoisha((int) ($row->sales ?? 0)));
        }

        return $result;
    }

    public function bestSellers(DateTimeImmutable $lastDay, int $days, int $limit = 5): array
    {
        // By id and name: a product that was deleted forever has no id any more, only its name.
        $rows = OrderLine::query()->toBase()
            ->whereIn('order_id', $this->sold($lastDay, $days)->select('id')->toBase())
            ->selectRaw('product_name, sum(quantity) as pieces')
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('pieces')
            ->orderBy('product_name')
            ->limit($limit)
            ->get();

        return array_values($rows->map(fn (object $row): BestSeller => new BestSeller((string) $row->product_name, (int) $row->pieces))->all());
    }

    /**
     * @return Builder<Order>
     */
    private function sold(DateTimeImmutable $lastDay, int $days): Builder
    {
        return Order::query()
            ->where('status', '!=', OrderStatus::Cancelled)
            ->where('created_at', '>=', $this->firstDay($lastDay, $days))
            ->where('created_at', '<', $lastDay->setTime(0, 0)->modify('+1 day'));
    }

    /** 7 days are today and the 6 days before. */
    private function firstDay(DateTimeImmutable $lastDay, int $days): DateTimeImmutable
    {
        return $lastDay->setTime(0, 0)->modify('-'.($days - 1).' days');
    }
}
