<?php

declare(strict_types=1);

namespace App\Modules\Customers\Infrastructure\Persistence\Repositories;

use App\Modules\Customers\Domain\Repositories\AddressRepository;
use App\Modules\Customers\Domain\ValueObjects\Address;
use App\Modules\Customers\Domain\ValueObjects\AddressDetails;
use App\Modules\Customers\Infrastructure\Persistence\Models\Address as AddressModel;
use Illuminate\Database\Eloquent\Builder;

final class EloquentAddressRepository implements AddressRepository
{
    public function ofCustomer(int $userId): array
    {
        $models = $this->of($userId)->orderByDesc('is_default')->orderByDesc('id')->get();

        return array_values($models->map(fn (AddressModel $model): Address => $this->toAddress($model))->all());
    }

    public function find(int $userId, int $id): ?Address
    {
        $model = $this->of($userId)->whereKey($id)->first();

        return $model === null ? null : $this->toAddress($model);
    }

    public function save(Address $address): int
    {
        $model = $address->id === null ? new AddressModel : $this->of($address->userId)->findOrFail($address->id);
        $details = $address->details;

        $model->fill([
            'label' => $details->label,
            'address' => $details->address,
            'area' => $details->area === '' ? null : $details->area,
            'delivery_zone_id' => $details->zoneId,
        ]);
        $model->user_id = $address->userId;
        $model->save();

        return $model->id;
    }

    public function makeDefault(int $userId, int $id): void
    {
        $this->of($userId)->whereKeyNot($id)->where('is_default', true)->update(['is_default' => false]);
        $this->of($userId)->whereKey($id)->update(['is_default' => true]);
    }

    public function delete(int $userId, int $id): void
    {
        $model = $this->of($userId)->findOrFail($id);
        $model->is_default = false;
        $model->save();
        $model->delete();
    }

    public function forceDeleteAll(int $userId): void
    {
        AddressModel::withTrashed()->where('user_id', $userId)->forceDelete();
    }

    /**
     * @return Builder<AddressModel>
     */
    private function of(int $userId): Builder
    {
        return AddressModel::query()->where('user_id', $userId);
    }

    private function toAddress(AddressModel $model): Address
    {
        return Address::reconstitute(
            $model->id,
            $model->user_id,
            AddressDetails::reconstitute($model->label, $model->address, $model->area ?? '', $model->delivery_zone_id),
            $model->is_default,
        );
    }
}
