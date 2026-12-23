<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\DTOs\AdminComboChoiceRow;
use App\Modules\Catalog\Application\DTOs\ComboItemOption;
use App\Modules\Catalog\Application\Queries\AdminComboQuery;
use App\Modules\Catalog\Domain\Entities\Product;
use App\Modules\Catalog\Domain\Repositories\ProductRepository;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Category as CategoryModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ComboChoice as ComboChoiceModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ComboSlot as ComboSlotModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ProductVariant as ProductVariantModel;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->query = app(AdminComboQuery::class);
    $this->pizza = CategoryModel::factory()->create(['name' => 'Pizza', 'sort' => 10]);
    $this->item = fn (string $name, int $taka, string $size = 'Large', ?CategoryModel $category = null): ProductModel => ProductModel::factory()
        ->for($category ?? $this->pizza)
        ->has(ProductVariantModel::factory()->asDefault()->state(['label' => $size, 'price' => $taka * 100]), 'variants')
        ->create(['name' => $name]);
    $this->combo = ProductModel::factory()->combo()->unpublished()
        ->has(ProductVariantModel::factory()->asDefault()->state(['label' => 'Combo', 'price' => 199_900]), 'variants')
        ->create();
    $this->slot = fn (string $name, int $quantity, int $sort): ComboSlotModel => $this->combo->comboSlots()->create(['name' => $name, 'quantity' => $quantity, 'sort' => $sort]);
    $this->choose = fn (ComboSlotModel $slot, ProductModel $item, bool $isDefault = false, int $upcharge = 0): ComboChoiceModel => $slot->choices()->create([
        'product_id' => $item->id, 'variant_id' => $item->variants()->firstOrFail()->id,
        'upcharge' => $upcharge * 100, 'is_default' => $isDefault, 'sort' => $isDefault ? 10 : 20,
    ]);
});

it('shows slots and choices in order, with the amount customers save', function (): void {
    $drink = ($this->slot)('Drink', 1, 20);
    $pizzas = ($this->slot)('Pizzas', 2, 10);
    ($this->choose)($pizzas, ($this->item)('Pepperoni', 1300), upcharge: 100);
    ($this->choose)($pizzas, ($this->item)('Margherita', 1000), isDefault: true);
    ($this->choose)($drink, ($this->item)('Cola', 150, '1.5 L'), isDefault: true);

    $detail = $this->query->combo($this->combo->id);

    expect(array_map(fn ($slot): string => "{$slot->name} x{$slot->quantity}", $detail->slots))->toBe(['Pizzas x2', 'Drink x1'])
        ->and(array_map(fn (AdminComboChoiceRow $row): array => [$row->productName, $row->variantLabel, $row->price->poisha(), $row->upchargeTaka, $row->isDefault, $row->problem], $detail->slots[0]->choices))
        ->toBe([['Margherita', 'Large', 100_000, '0.00', true, null], ['Pepperoni', 'Large', 130_000, '100.00', false, null]])
        ->and($detail->isPublished)->toBeFalse()
        ->and($detail->bundlePrice->poisha())->toBe(199_900)
        // 2 x 1000 + 150 - 1999
        ->and($detail->savings->poisha())->toBe(15_100);
});

it('says why a choice cannot be picked now', function (): void {
    $slot = ($this->slot)('Pizzas', 1, 10);
    $items = array_map(fn (string $name): ProductModel => ($this->item)($name, 500), ['Fine', 'Sold out', 'Hidden', 'Deleted', 'Resized']);
    foreach ($items as $item) {
        ($this->choose)($slot, $item, $item === $items[0]);
    }
    $items[1]->update(['is_available' => false]);
    $items[2]->update(['is_published' => false]);
    $items[3]->delete();
    $items[4]->variants()->firstOrFail()->delete();

    $problems = [];
    foreach ($this->query->combo($this->combo->id)->slots[0]->choices as $row) {
        $problems[$row->productName] = $row->problem;
    }

    expect($problems)->toBe(['Fine' => null, 'Sold out' => 'Sold out', 'Hidden' => 'Hidden', 'Deleted' => 'In the trash', 'Resized' => 'Size removed']);
});

it('finds no combo behind a normal product or an unknown id, and none saves nothing yet', function (): void {
    expect($this->query->combo(($this->item)('Margherita', 500)->id))->toBeNull()
        ->and($this->query->combo(424242))->toBeNull()
        ->and($this->query->combo($this->combo->id)->savings->isZero())->toBeTrue();
});

it('needs the same number of queries for one choice and for ten', function (): void {
    $slot = ($this->slot)('Pizzas', 1, 10);
    ($this->choose)($slot, ($this->item)('First', 500), isDefault: true);
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->query->combo($this->combo->id);

        return count(DB::getQueryLog());
    };
    $one = $count();

    foreach (range(2, 10) as $number) {
        ($this->choose)($slot, ($this->item)("Pizza {$number}", 500));
    }

    expect($count())->toBe($one);
});

it('offers standard items only, in menu order, and the sizes of a category with its sub-categories', function (): void {
    $drinks = CategoryModel::factory()->create(['name' => 'Drinks', 'sort' => 5]);
    $shakes = CategoryModel::factory()->childOf($drinks)->create(['name' => 'Milkshakes', 'sort' => 30]);
    ($this->item)('Margherita', 500);
    ($this->item)('Cola', 150, '1.5 L', $drinks);
    ($this->item)('Vanilla', 250, 'Regular', $shakes);
    ($this->item)('Chocolate', 250, 'regular', $shakes);
    ($this->item)('Old', 250, 'Tiny', $shakes)->delete();

    $labels = array_map(fn (ComboItemOption $option): string => "{$option->categoryName}: {$option->productName}", $this->query->itemOptions());

    expect($labels[0])->toBe('Drinks: Cola')
        ->and($labels[1])->toBe('Pizza: Margherita')
        ->and($labels)->toHaveCount(4)
        ->and(array_map(mb_strtolower(...), $this->query->sizesInCategory($drinks->id)))->toEqualCanonicalizing(['1.5 l', 'regular'])
        ->and($this->query->sizesInCategory($this->pizza->id))->toBe(['Large']);
});

it('finds the products of a category and its sub-categories, hidden ones too', function (): void {
    $sub = CategoryModel::factory()->childOf($this->pizza)->create();
    ($this->item)('Second', 500, category: $sub)->update(['sort' => 20, 'is_published' => false]);
    ($this->item)('First', 500)->update(['sort' => 10]);
    ($this->item)('Deleted', 500)->delete();
    ($this->item)('Elsewhere', 500, category: CategoryModel::factory()->create());

    $names = array_map(fn (Product $product): string => $product->name(), app(ProductRepository::class)->findInCategory($this->pizza->id));

    expect($names)->toBe(['First', 'Second'])
        ->and(app(ProductRepository::class)->findInCategory(424242))->toBe([]);
});
