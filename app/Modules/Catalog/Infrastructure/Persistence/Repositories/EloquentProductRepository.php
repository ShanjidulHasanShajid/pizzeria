<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Persistence\Repositories;

use App\Modules\Catalog\Domain\Entities\ComboChoice;
use App\Modules\Catalog\Domain\Entities\ComboSlot;
use App\Modules\Catalog\Domain\Entities\Product;
use App\Modules\Catalog\Domain\Enums\ProductType;
use App\Modules\Catalog\Domain\Repositories\ProductRepository;
use App\Modules\Catalog\Infrastructure\Persistence\Mappers\ProductMapper;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Category as CategoryModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ComboChoice as ComboChoiceModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ComboSlot as ComboSlotModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Shared\Domain\ValueObjects\Slug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class EloquentProductRepository implements ProductRepository
{
    /** Everything the mapper needs. */
    private const PARTS = ['variants', 'images', 'comboSlots.choices', 'tagsIncludingDeleted'];

    public function __construct(private readonly ProductMapper $mapper) {}

    public function find(int $id): ?Product
    {
        $model = $this->aggregateQuery()->find($id);

        return $model === null ? null : $this->mapper->toEntity($model);
    }

    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $models = $this->aggregateQuery()->whereKey($ids)->get();

        return array_values($models->map(fn (ProductModel $model): Product => $this->mapper->toEntity($model))->all());
    }

    public function findInCategory(int $categoryId): array
    {
        $categoryIds = CategoryModel::query()->whereKey($categoryId)->orWhere('parent_id', $categoryId)->pluck('id');
        $models = $this->aggregateQuery()->whereIn('category_id', $categoryIds)->orderBy('sort')->orderBy('id')->get();

        return array_values($models->map(fn (ProductModel $model): Product => $this->mapper->toEntity($model))->all());
    }

    public function findTrashed(int $id): ?Product
    {
        $model = ProductModel::onlyTrashed()->with(self::PARTS)->find($id);

        return $model === null ? null : $this->mapper->toEntity($model);
    }

    public function forceDelete(int $id): void
    {
        ProductModel::onlyTrashed()->findOrFail($id)->forceDelete();
    }

    /**
     * The whole aggregate in one transaction: the product row, then its variants,
     * images, combo slots and tag links. Either everything is saved, or nothing.
     */
    public function save(Product $product): int
    {
        return DB::transaction(function () use ($product): int {
            $id = $product->id();
            $model = $id === null ? new ProductModel : ProductModel::query()->findOrFail($id);

            $model->fill($this->mapper->toAttributes($product));
            $model->save();

            $this->saveVariants($model, $product);
            $this->saveImages($model, $product);

            if ($product->type() === ProductType::Combo) {
                $this->saveSlots($model, $product);
            }

            $model->tags()->sync($product->tagIds());

            return $model->id;
        });
    }

    public function delete(int $id): void
    {
        ProductModel::query()->findOrFail($id)->delete();
    }

    public function restore(int $id): void
    {
        ProductModel::onlyTrashed()->findOrFail($id)->restore();
    }

    public function isUsedInCombos(int $id): bool
    {
        return ComboChoiceModel::query()->where('product_id', $id)->exists();
    }

    public function slugExists(Slug $slug, ?int $ignoreId = null): bool
    {
        $query = ProductModel::withTrashed()->where('slug', $slug->value());

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }

    /**
     * Products that are not deleted, with everything the mapper needs, in 6 queries at most
     * (products, variants, images, slots, choices, tag links), however many products there are.
     *
     * @return Builder<ProductModel>
     */
    private function aggregateQuery(): Builder
    {
        return ProductModel::query()->with(self::PARTS);
    }

    /**
     * Inserts new variants, updates known ones, and soft-deletes the rows of variants
     * the aggregate no longer has (old cart lines and orders may still point to them).
     */
    private function saveVariants(ProductModel $model, Product $product): void
    {
        $keptIds = [];

        foreach ($product->variants() as $variant) {
            $attributes = $this->mapper->variantAttributes($variant);
            $variantId = $variant->id();

            if ($variantId === null) {
                $keptIds[] = $model->variants()->create($attributes)->id;

                continue;
            }

            $row = $model->variants()->findOrFail($variantId);
            $row->update($attributes);
            $keptIds[] = $row->id;
        }

        $model->variants()->whereNotIn('id', $keptIds)->delete();
    }

    /**
     * Slots and choices keep their rows too, because carts remember their ids. What the combo no
     * longer has is deleted first: a choice may come back in the same save, and a slot can have
     * every variant only once.
     */
    private function saveSlots(ProductModel $model, Product $product): void
    {
        $model->comboSlots()->whereNotIn('id', $this->ids($product->slots()))->delete();

        foreach ($product->slots() as $slot) {
            $attributes = $this->mapper->slotAttributes($slot);
            $slotId = $slot->id();

            if ($slotId === null) {
                $row = $model->comboSlots()->create($attributes);
            } else {
                $row = $model->comboSlots()->findOrFail($slotId);
                $row->update($attributes);
            }

            $this->saveChoices($row, $slot);
        }
    }

    private function saveChoices(ComboSlotModel $model, ComboSlot $slot): void
    {
        $model->choices()->whereNotIn('id', $this->ids($slot->choices()))->delete();

        foreach ($slot->choices() as $choice) {
            $attributes = $this->mapper->choiceAttributes($choice);
            $choiceId = $choice->id();

            if ($choiceId === null) {
                $model->choices()->create($attributes);
            } else {
                $model->choices()->findOrFail($choiceId)->update($attributes);
            }
        }
    }

    /**
     * @param  list<ComboSlot|ComboChoice>  $parts
     * @return list<int> the ids of those that are already saved
     */
    private function ids(array $parts): array
    {
        $ids = [];

        foreach ($parts as $part) {
            if ($part->id() !== null) {
                $ids[] = $part->id();
            }
        }

        return $ids;
    }

    /**
     * Same idea for images, but removed image rows are really deleted (no Trash for images).
     */
    private function saveImages(ProductModel $model, Product $product): void
    {
        $keptIds = [];

        foreach ($product->images() as $image) {
            $attributes = $this->mapper->imageAttributes($image);
            $imageId = $image->id();

            if ($imageId === null) {
                $keptIds[] = $model->images()->create($attributes)->id;

                continue;
            }

            $row = $model->images()->findOrFail($imageId);
            $row->update($attributes);
            $keptIds[] = $row->id;
        }

        $model->images()->whereNotIn('id', $keptIds)->delete();
    }
}
