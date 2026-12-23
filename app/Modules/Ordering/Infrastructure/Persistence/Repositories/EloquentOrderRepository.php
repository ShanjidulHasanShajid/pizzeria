<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Persistence\Repositories;

use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Domain\ValueObjects\IdempotencyKey;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Infrastructure\Persistence\Mappers\OrderMapper;
use App\Modules\Ordering\Infrastructure\Persistence\Models\Order as OrderModel;
use Illuminate\Support\Facades\DB;

final class EloquentOrderRepository implements OrderRepository
{
    public function __construct(private readonly OrderMapper $mapper) {}

    public function find(int $id): ?Order
    {
        return $this->firstWhere('id', $id);
    }

    public function findAndLock(int $id): ?Order
    {
        // Two queries: only the row of the order is locked, and everything else is read after the lock.
        $lockedId = OrderModel::query()->whereKey($id)->lockForUpdate()->value('id');

        return $lockedId === null ? null : $this->find($id);
    }

    public function findByNumber(OrderNumber $number): ?Order
    {
        return $this->firstWhere('order_number', $number->value());
    }

    public function findByIdempotencyKey(IdempotencyKey $key): ?Order
    {
        return $this->firstWhere('idempotency_key', $key->value());
    }

    public function save(Order $order): int
    {
        return DB::transaction(function () use ($order): int {
            $id = $order->id();
            $model = $id === null ? $this->insert($order) : OrderModel::query()->findOrFail($id);

            if ($id !== null) {
                $model->update($this->mapper->toStatusRow($order));
            }

            $this->addNewHistory($model, $order);

            return $model->id;
        });
    }

    private function firstWhere(string $column, int|string $value): ?Order
    {
        $model = OrderModel::query()->with(['lines', 'history'])->where($column, $value)->first();

        return $model === null ? null : $this->mapper->toEntity($model);
    }

    private function insert(Order $order): OrderModel
    {
        $model = new OrderModel($this->mapper->toRow($order));
        $model->setCreatedAt($order->placedAt()); // the clock of the use case and not the one of Eloquent
        $model->save();

        $model->lines()->createMany(array_map($this->mapper->toLineRow(...), $order->lines()));

        return $model;
    }

    /** The history only grows, so what comes after the saved rows is new. */
    private function addNewHistory(OrderModel $model, Order $order): void
    {
        foreach (array_slice($order->history(), $model->history()->count()) as $change) {
            $row = $model->history()->make($this->mapper->toHistoryRow($change));
            $row->setCreatedAt($change->at);
            $row->save();
        }
    }
}
