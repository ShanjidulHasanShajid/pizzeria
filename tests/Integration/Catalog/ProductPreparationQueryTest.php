<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\Queries\ProductPreparationQuery;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Category as CategoryModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\KitchenStation as KitchenStationModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->product = fn (string $station, int $minutes): ProductModel => ProductModel::factory()
        ->for(CategoryModel::factory()->for(KitchenStationModel::factory()->create(['name' => $station])))
        ->create(['lead_time_minutes' => $minutes]);
    $this->query = app(ProductPreparationQuery::class);
});

it('gives kitchen station and lead time of several products with one query', function (): void {
    $pizza = ($this->product)('Oven', 25);
    $cake = ($this->product)('Desserts', 0);
    DB::enableQueryLog();

    $preparations = $this->query->byIds([$pizza->id, $cake->id, 424242]);

    expect(DB::getQueryLog())->toHaveCount(1)
        ->and($preparations)->toHaveCount(2)
        ->and($preparations[$pizza->id]->kitchenStation)->toBe('Oven')
        ->and($preparations[$pizza->id]->leadMinutes)->toBe(25)
        ->and($preparations[$cake->id]->leadMinutes)->toBe(0);
});

it('knows a gift box', function (): void {
    $gift = ProductModel::factory()->giftBox()->create();
    $combo = ProductModel::factory()->combo()->create();
    $preparations = $this->query->byIds([$gift->id, $combo->id]);

    expect($preparations[$gift->id]->isGiftBox)->toBeTrue()
        ->and($preparations[$combo->id]->isGiftBox)->toBeFalse();
});

it('also knows hidden and deleted products', function (): void {
    $hidden = ($this->product)('Oven', 25);
    $hidden->update(['is_published' => false]);
    $deleted = ($this->product)('Fryer', 10);
    $deleted->delete();

    expect($this->query->byIds([$hidden->id, $deleted->id]))->toHaveCount(2);
});

it('answers no ids without asking the database', function (): void {
    DB::enableQueryLog();

    expect($this->query->byIds([]))->toBe([])
        ->and(DB::getQueryLog())->toBe([]);
});
