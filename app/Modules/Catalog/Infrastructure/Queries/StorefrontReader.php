<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Queries;

use App\Modules\Catalog\Application\DTOs\CategoryNode;
use App\Modules\Catalog\Application\DTOs\ProductCard;
use App\Modules\Catalog\Application\DTOs\TagBadge;
use App\Modules\Catalog\Application\Ports\ComboSavings;
use App\Modules\Catalog\Application\Ports\ProductOptions;
use App\Modules\Catalog\Domain\Enums\ProductType;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Category as CategoryModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ProductVariant as ProductVariantModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Tag as TagModel;
use App\Modules\Shared\Domain\ValueObjects\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * What the storefront queries share: how cards and category nodes are built, always from visible products.
 */
final class StorefrontReader
{
    public function __construct(
        private readonly ProductVisibility $visibility,
        private readonly ProductOptions $options,
        private readonly ComboSavings $savings,
    ) {}

    /**
     * Every list of products starts here. See ProductVisibility.
     *
     * @return Builder<ProductModel>
     */
    public function visibleProducts(): Builder
    {
        return $this->visibility->visibleProducts();
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $categories
     * @return Builder<TModel>
     */
    public function onlyVisible(Builder $categories): Builder
    {
        return $this->visibility->onlyVisible($categories);
    }

    /**
     * Products whose name or short description contains the words.
     *
     * @param  Builder<ProductModel>  $query
     * @return Builder<ProductModel>
     */
    public function matching(Builder $query, string $term): Builder
    {
        $like = $this->contains($term);

        return $query->where(function (Builder $match) use ($like): void {
            $match->where('name', 'like', $like)->orWhere('short_description', 'like', $like);
        });
    }

    /**
     * @param  Builder<ProductModel>  $query
     * @return Builder<ProductModel>
     */
    public function nameMatchesFirst(Builder $query, string $term): Builder
    {
        return $query->orderByRaw('case when name like ? then 0 else 1 end', [$this->contains($term)]);
    }

    /**
     * Cards in sort order.
     *
     * @param  Builder<ProductModel>  $query
     * @return list<ProductCard>
     */
    public function cards(Builder $query, ?int $limit = null): array
    {
        $query->orderBy('sort')->orderBy('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $this->load($query);
    }

    /**
     * Cards in the order of the query. Loads what a card needs with a few extra queries in
     * total, not per product.
     *
     * @param  Builder<ProductModel>  $query
     * @return list<ProductCard>
     */
    public function load(Builder $query): array
    {
        $products = $query->with(['variants', 'mainImage', 'tags'])->get();
        $ids = array_values($products->map(fn (ProductModel $product): int => $product->id)->all());
        $withOptions = $ids === [] ? [] : $this->options->idsWithOptions($ids);
        $combos = $products->filter(fn (ProductModel $product): bool => $product->type === ProductType::Combo);
        $savings = $combos->isEmpty() ? [] : $this->savings->of(array_values($combos->map(fn (ProductModel $combo): int => $combo->id)->all()));

        return array_values($products->map(
            fn (ProductModel $product): ProductCard => $this->toCard(
                $product,
                in_array($product->id, $withOptions, true),
                $savings[$product->id] ?? Money::zero(),
            ),
        )->all());
    }

    /**
     * Active tags only, in their sort order. Deleted tags are already left out by the relation.
     *
     * @return list<TagBadge>
     */
    public function tagBadges(ProductModel $product): array
    {
        return array_values($product->tags
            ->filter(fn (TagModel $tag): bool => $tag->is_active)
            ->sortBy('sort')
            ->map(fn (TagModel $tag): TagBadge => $this->toBadge($tag))
            ->all());
    }

    public function toBadge(TagModel $tag): TagBadge
    {
        return new TagBadge($tag->name, $tag->slug, $tag->type, $tag->icon);
    }

    /**
     * Top-level categories in sort order, each with its active sub-categories.
     *
     * @param  Builder<CategoryModel>  $topLevel
     * @return list<CategoryNode>
     */
    public function categoryNodes(Builder $topLevel): array
    {
        $categories = $topLevel->whereNull('parent_id')
            ->where('is_active', true)
            ->with('children')
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return array_values($categories->map(
            fn (CategoryModel $category): CategoryNode => $this->toNode($category, $this->activeChildren($category)),
        )->all());
    }

    /**
     * @return list<CategoryNode>
     */
    public function activeChildren(CategoryModel $category): array
    {
        return array_values($category->children
            ->filter(fn (CategoryModel $child): bool => $child->is_active)
            ->sortBy('sort')
            ->map(fn (CategoryModel $child): CategoryNode => $this->toNode($child))
            ->all());
    }

    /** Escapes % and _ so a search for "50%" does not act as a wildcard. */
    private function contains(string $term): string
    {
        return '%'.addcslashes($term, '%_\\').'%';
    }

    private function toCard(ProductModel $product, bool $hasOptions, Money $savings): ProductCard
    {
        $variants = $product->variants->sortBy('sort')->values();
        $available = $variants->where('is_available', true);
        // "from" price: the cheapest available variant; when none is available, the cheapest one.
        $priced = $available->isNotEmpty() ? $available : $variants;
        $image = $product->mainImage;

        return new ProductCard(
            id: $product->id,
            slug: $product->slug,
            name: $product->name,
            shortDescription: $product->short_description,
            type: $product->type,
            fromPrice: Money::fromPoisha((int) $priced->min('price')),
            hasSeveralPrices: $priced->pluck('price')->unique()->count() > 1,
            variantLabels: array_values($variants->map(fn (ProductVariantModel $variant): string => $variant->label)->all()),
            imagePath: $image === null ? null : ($image->thumbnail_path ?? $image->path),
            tags: $this->tagBadges($product),
            isNew: $product->is_new,
            isHot: $product->is_hot,
            isAvailable: $product->is_available && $available->isNotEmpty(),
            hasOptions: $hasOptions,
            onlyVariantId: $variants->count() === 1 ? $variants->first()->id : null,
            savings: $savings,
        );
    }

    /**
     * @param  list<CategoryNode>  $children
     */
    private function toNode(CategoryModel $category, array $children = []): CategoryNode
    {
        return new CategoryNode(
            id: $category->id,
            name: $category->name,
            slug: $category->slug,
            imagePath: $category->image_thumbnail_path ?? $category->image_path,
            children: $children,
        );
    }
}
