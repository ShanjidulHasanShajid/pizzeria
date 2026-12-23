<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Queries;

use App\Modules\Catalog\Application\DTOs\AdminComboChoiceRow;
use App\Modules\Catalog\Application\DTOs\AdminComboDetail;
use App\Modules\Catalog\Application\DTOs\AdminComboSlotRow;
use App\Modules\Catalog\Application\DTOs\ComboChoiceFacts;
use App\Modules\Catalog\Application\DTOs\ComboItemOption;
use App\Modules\Catalog\Application\DTOs\ComboPricingFacts;
use App\Modules\Catalog\Application\DTOs\ComboSlotFacts;
use App\Modules\Catalog\Application\DTOs\VariantPricingFacts;
use App\Modules\Catalog\Application\Ports\ComboSavings;
use App\Modules\Catalog\Application\Queries\AdminComboQuery;
use App\Modules\Catalog\Application\Queries\ComboPricingQuery;
use App\Modules\Catalog\Domain\Enums\ProductType;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Category as CategoryModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ProductVariant as ProductVariantModel;
use App\Modules\Shared\Domain\ValueObjects\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class EloquentAdminComboQuery implements AdminComboQuery
{
    public function __construct(
        private readonly ComboPricingQuery $combos,
        private readonly ComboSavings $savings,
    ) {}

    public function combo(int $id): ?AdminComboDetail
    {
        $facts = $this->combos->facts($id);

        if ($facts === null) {
            return null;
        }

        $variants = $this->variantsOf($facts);

        return new AdminComboDetail(
            id: $id,
            isPublished: (bool) ProductModel::query()->whereKey($id)->value('is_published'),
            bundlePrice: $facts->combo->variants[0]->price,
            savings: $this->savings->of([$id])[$id],
            slots: array_map(fn (ComboSlotFacts $slot): AdminComboSlotRow => new AdminComboSlotRow(
                $slot->id,
                $slot->name,
                $slot->quantity,
                array_map(fn (ComboChoiceFacts $choice): AdminComboChoiceRow => $this->toChoiceRow($choice, $variants), $slot->choices),
            ), $facts->slots),
        );
    }

    public function itemOptions(): array
    {
        $options = [];
        $productsByCategory = $this->standardProducts()->get()->groupBy('category_id');

        foreach (CategoryModel::query()->orderBy('sort')->orderBy('id')->get(['id', 'name']) as $category) {
            foreach ($productsByCategory->get($category->id, []) as $product) {
                foreach ($product->variants->sortBy('sort') as $variant) {
                    $options[] = new ComboItemOption(
                        $product->id,
                        $variant->id,
                        $category->name,
                        $product->name,
                        $variant->label,
                        Money::fromPoisha($variant->price),
                    );
                }
            }
        }

        return $options;
    }

    public function sizesInCategory(int $categoryId): array
    {
        $labels = [];

        foreach ($this->standardProducts()->whereIn('category_id', $this->familyOf($categoryId))->get() as $product) {
            foreach ($product->variants->sortBy('sort') as $variant) {
                // "Large" and "large" are the same size, as in the domain.
                $labels[mb_strtolower($variant->label)] ??= $variant->label;
            }
        }

        return array_values($labels);
    }

    /**
     * @param  Collection<int, ProductVariantModel>  $variants  by id
     */
    private function toChoiceRow(ComboChoiceFacts $choice, Collection $variants): AdminComboChoiceRow
    {
        $variant = $variants->get($choice->variantId);

        return new AdminComboChoiceRow(
            id: $choice->id,
            productId: (int) $variant?->product_id,
            variantId: $choice->variantId,
            productName: (string) $variant?->product?->name,
            variantLabel: (string) $variant?->label,
            price: Money::fromPoisha((int) $variant?->price),
            upchargeTaka: $choice->upcharge->toTakaString(),
            isDefault: $choice->isDefault,
            problem: $this->problemOf($choice),
        );
    }

    private function problemOf(ComboChoiceFacts $choice): ?string
    {
        if ($choice->item === null) {
            return 'In the trash';
        }

        $variant = array_find($choice->item->variants, fn (VariantPricingFacts $variant): bool => $variant->id === $choice->variantId);

        return match (true) {
            $variant === null => 'Size removed',
            ! $choice->item->isVisible => 'Hidden',
            ! $choice->item->isAvailable, ! $variant->isAvailable => 'Sold out',
            default => null,
        };
    }

    /**
     * Names and prices of all chosen sizes, also deleted ones: the admin must see what to replace.
     *
     * @return Collection<int, ProductVariantModel> by id
     */
    private function variantsOf(ComboPricingFacts $facts): Collection
    {
        $ids = [];

        foreach ($facts->slots as $slot) {
            foreach ($slot->choices as $choice) {
                $ids[] = $choice->variantId;
            }
        }

        return ProductVariantModel::withTrashed()
            ->with(['product' => fn ($product) => $product->withTrashed()])
            ->whereKey($ids)
            ->get()
            ->keyBy('id');
    }

    /**
     * @return Builder<ProductModel>
     */
    private function standardProducts(): Builder
    {
        return ProductModel::query()
            ->where('type', ProductType::Standard->value)
            ->with('variants')
            ->orderBy('sort')
            ->orderBy('id');
    }

    /**
     * @return list<int> the category and its sub-categories
     */
    private function familyOf(int $categoryId): array
    {
        return array_values(CategoryModel::query()
            ->whereKey($categoryId)
            ->orWhere('parent_id', $categoryId)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }
}
