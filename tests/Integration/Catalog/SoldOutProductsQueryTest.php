<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\Queries\SoldOutProductsQuery;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Category as CategoryModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ProductVariant as ProductVariantModel;

beforeEach(function (): void {
    $category = CategoryModel::factory()->create(['is_active' => true]);
    /** Two sizes; $sizes says which of them can be ordered. */
    $this->product = function (string $name, bool $isAvailable, array $sizes = [true, true], bool $isPublished = true) use ($category): ProductModel {
        $product = ProductModel::factory()->for($category)->create(['name' => $name, 'is_available' => $isAvailable, 'is_published' => $isPublished]);
        $product->variants()->forceDelete();

        foreach ($sizes as $i => $canBeOrdered) {
            ProductVariantModel::factory()->for($product)->create(['label' => "Size {$i}", 'is_available' => $canBeOrdered]);
        }

        return $product;
    };
    $this->names = fn (): array => app(SoldOutProductsQuery::class)->names();
});

it('finds products that are switched off and products without a size to order', function (): void {
    ($this->product)('Margherita', true);
    ($this->product)('Only small left', true, [true, false]);
    ($this->product)('Cheesecake', false);
    ($this->product)('Beef Pie', true, [false, false]);

    expect(($this->names)())->toEqualCanonicalizing(['Cheesecake', 'Beef Pie']);
});

it('leaves out what customers do not see', function (): void {
    ($this->product)('Hidden', false, isPublished: false);
    ($this->product)('Deleted', false)->delete();

    expect(($this->names)())->toBe([]);
});
