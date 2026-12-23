<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Repositories;

use App\Modules\Catalog\Domain\Entities\Product;
use App\Modules\Shared\Domain\ValueObjects\Slug;

interface ProductRepository
{
    /** A product that is not deleted, with its variants, images and tag ids, or null. */
    public function find(int $id): ?Product;

    /**
     * Products that are not deleted. Unknown or deleted ids are skipped.
     *
     * @param  list<int>  $ids
     * @return list<Product>
     */
    public function findByIds(array $ids): array;

    /**
     * The products of a category and its sub-categories that are not deleted, hidden ones
     * included, in menu order. Empty for an unknown category.
     *
     * @return list<Product>
     */
    public function findInCategory(int $categoryId): array;

    /**
     * Saves the whole aggregate in one go and returns the product id:
     * new variants and images are inserted, changed ones updated, removed ones deleted
     * (variants soft-deleted, images, combo slots and choices deleted), and the tag links replaced.
     */
    public function save(Product $product): int;

    /** Soft delete. Old orders keep their snapshots, so nothing else changes. */
    public function delete(int $id): void;

    public function restore(int $id): void;

    /** Is the product a choice in any combo? Combos in the Trash count too. */
    public function isUsedInCombos(int $id): bool;

    /** Looks at deleted rows too. $ignoreId skips the product that is being edited. */
    public function slugExists(Slug $slug, ?int $ignoreId = null): bool;

    /** A product that is in the Trash, with its variants, images and tag ids, or null. */
    public function findTrashed(int $id): ?Product;

    /**
     * Deletes a product that is in the Trash for good. Its variant, image and tag rows go with it
     * (the foreign keys cascade). The caller deletes the image files.
     */
    public function forceDelete(int $id): void;
}
