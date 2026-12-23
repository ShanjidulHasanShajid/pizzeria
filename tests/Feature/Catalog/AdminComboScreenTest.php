<?php

declare(strict_types=1);

use App\Modules\Catalog\Infrastructure\Persistence\Models\Category as CategoryModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ComboChoice as ComboChoiceModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ComboSlot as ComboSlotModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ProductVariant as ProductVariantModel;
use App\Modules\Catalog\Presentation\Livewire\Admin\ComboSlots;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use Livewire\Livewire;

/**
 * What the combo form posts.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function comboPayload(int $categoryId, array $changes = []): array
{
    return [
        'type' => 'combo',
        'category_id' => $categoryId,
        'name' => 'Family Combo',
        'lead_time_minutes' => '0',
        'is_available' => '1',
        'variants' => [['id' => '', 'label' => 'Combo', 'price' => '1999']],
        'default_variant' => '0',
        'available_from' => '',
        'available_until' => '',
        ...$changes,
    ];
}

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->create());
    $this->deals = CategoryModel::factory()->create(['name' => 'Meal Deals']);
    $this->pizza = CategoryModel::factory()->create(['name' => 'Pizza']);
    $this->drinks = CategoryModel::factory()->create(['name' => 'Drinks']);
    $this->item = fn (CategoryModel $category, string $name, string $size, int $taka): ProductModel => ProductModel::factory()->for($category)
        ->has(ProductVariantModel::factory()->asDefault()->state(['label' => $size, 'price' => $taka * 100]), 'variants')
        ->create(['name' => $name, 'sort' => 10]);
    $this->margherita = ($this->item)($this->pizza, 'Margherita', 'Large', 1000);
    $this->pepperoni = ($this->item)($this->pizza, 'Pepperoni', 'Large', 1300);
    $this->cola = ($this->item)($this->drinks, 'Cola', '1.5 L', 150);
    $this->variantOf = fn (ProductModel $product): string => (string) $product->variants()->firstOrFail()->id;

    $this->combo = ProductModel::factory()->combo()->unpublished()->for($this->deals)->create(['name' => 'Lunch Deal']);
    $this->component = fn (?int $id = null) => Livewire::test(ComboSlots::class, ['comboId' => $id ?? $this->combo->id]);
    $this->makeSlot = function (string $name, ProductModel ...$items): ComboSlotModel {
        $slot = $this->combo->comboSlots()->create(['name' => $name, 'quantity' => 1, 'sort' => ComboSlotModel::query()->count() * 10 + 10]);
        foreach ($items as $index => $item) {
            $slot->choices()->create(['product_id' => $item->id, 'variant_id' => ($this->variantOf)($item), 'upcharge' => 0, 'is_default' => $index === 0, 'sort' => $index * 10 + 10]);
        }

        return $slot;
    };
});

describe('the product form of a combo', function (): void {
    it('has a bundle price and dates, but no variants, options or minutes', function (): void {
        $this->get('/admin/products')->assertSee('Add combo');
        $this->get('/admin/products/create?type=combo')->assertOk()
            ->assertSee('Bundle price')->assertSee('Limited offer')->assertDontSee('Add variant')->assertDontSee('Minutes to prepare');
        $this->get('/admin/products/create')->assertOk()->assertSee('Add variant')->assertDontSee('Bundle price')->assertDontSee('Gift box');
        $this->get("/admin/products/{$this->combo->id}/edit")->assertOk()->assertSeeLivewire('catalog.admin.combo-slots');
        $this->get("/admin/products/{$this->margherita->id}/edit")->assertOk()->assertDontSeeLivewire('catalog.admin.combo-slots');
    });

    it('creates a hidden combo with one bundle price and its dates', function (): void {
        $this->post('/admin/products', comboPayload($this->deals->id, ['available_from' => '2026-12-24T10:00', 'available_until' => '2026-12-31T22:00']))
            ->assertSessionHasNoErrors();

        $combo = ProductModel::query()->where('name', 'Family Combo')->firstOrFail();

        expect($combo->type->value)->toBe('combo')
            ->and($combo->is_published)->toBeFalse()
            ->and($combo->variants()->pluck('price')->all())->toBe([199_900])
            ->and($combo->available_from->format('Y-m-d H:i'))->toBe('2026-12-24 10:00')
            ->and($combo->available_until->format('Y-m-d H:i'))->toBe('2026-12-31 22:00');
        $this->get("/admin/products/{$combo->id}/edit")->assertSee('2026-12-24T10:00')->assertSee('1999.00');
    });

    it('explains wrong input', function (array $changes, string $field): void {
        $this->post('/admin/products', comboPayload($this->deals->id, $changes))->assertSessionHasErrors($field);

        expect(ProductModel::query()->where('name', 'Family Combo')->exists())->toBeFalse();
    })->with([
        'no price' => [['variants' => [['label' => 'Combo', 'price' => '']]], 'variants.0.price'],
        'two prices' => [['variants' => [['label' => 'A', 'price' => '1'], ['label' => 'B', 'price' => '2']]], 'variants'],
        'the end before the start' => [['available_from' => '2026-12-31T10:00', 'available_until' => '2026-12-24T10:00'], 'available_until'],
        'published without slots' => [['is_published' => '1'], 'is_published'],
        'a type that has its own screen' => [['type' => 'builder'], 'type'],
    ]);

    it('changes price and dates without touching the slots, and removes the dates again', function (): void {
        ($this->makeSlot)('Pizza', $this->margherita);
        $save = fn (array $changes) => $this->put("/admin/products/{$this->combo->id}", comboPayload($this->deals->id, [
            'variants' => [['id' => ($this->variantOf)($this->combo), 'label' => 'Combo', 'price' => '899']], 'is_published' => '1', ...$changes,
        ]))->assertSessionHasNoErrors();

        $save(['available_until' => '2026-12-31T22:00']);
        expect($this->combo->fresh()->available_until)->not->toBeNull()
            ->and($this->combo->fresh()->is_published)->toBeTrue()
            ->and($this->combo->variants()->pluck('price')->all())->toBe([89_900])
            ->and(ComboChoiceModel::query()->count())->toBe(1);

        $save([]);
        expect($this->combo->fresh()->available_until)->toBeNull();
    });

    it('makes a combo a gift box and back', function (): void {
        $this->post('/admin/products', comboPayload($this->deals->id, ['is_giftable' => '1']))->assertSessionHasNoErrors();
        $combo = ProductModel::query()->where('name', 'Family Combo')->firstOrFail();
        expect($combo->is_giftable)->toBeTrue();
        $this->get("/admin/products/{$combo->id}/edit")->assertSeeHtmlInOrder(['name="is_giftable" value="1"', 'checked', 'Gift box']);

        $this->put("/admin/products/{$combo->id}", comboPayload($this->deals->id, [
            'variants' => [['id' => ($this->variantOf)($combo), 'label' => 'Combo', 'price' => '1999']], 'is_giftable' => '0',
        ]))->assertSessionHasNoErrors();
        expect($combo->fresh()->is_giftable)->toBeFalse();
    });

    it('ignores dates, a type and the gift switch that are sent for a normal product', function (): void {
        $this->put("/admin/products/{$this->margherita->id}", comboPayload($this->pizza->id, [
            'variants' => [['id' => ($this->variantOf)($this->margherita), 'label' => 'Large', 'price' => '1000']], 'available_until' => '2026-12-31T22:00', 'is_giftable' => '1',
        ]))->assertSessionHasNoErrors();

        expect($this->margherita->fresh()->type->value)->toBe('standard')
            ->and($this->margherita->fresh()->available_until)->toBeNull()
            ->and($this->margherita->fresh()->is_giftable)->toBeFalse();
    });
});

describe('the slots', function (): void {
    it('builds the Family Combo from nothing, shows the saving, and publishes it', function (): void {
        $this->post('/admin/products', comboPayload($this->deals->id));
        $combo = ProductModel::query()->where('name', 'Family Combo')->firstOrFail();

        $screen = ($this->component)($combo->id)
            ->assertSee('label yet. It appears when')
            ->set('newSlot.name', 'Choose your pizzas')->set('newSlot.quantity', '2')->call('addSlot')->assertHasNoErrors()
            ->set('newSlot.name', 'Choose a drink')->call('addSlot')->assertHasNoErrors();
        [$pizzas, $drink] = $combo->comboSlots()->orderBy('sort')->get()->all();

        $screen->set("bulk.{$pizzas->id}.categoryId", (string) $this->pizza->id)
            ->set("bulk.{$pizzas->id}.size", 'Large')
            ->call('bulkAdd', $pizzas->id)->assertHasNoErrors()->assertSee('2 added.')
            ->set("newChoice.{$drink->id}.variantId", ($this->variantOf)($this->cola))
            ->call('addChoice', $drink->id)->assertHasNoErrors()
            // 2 x 1000 + 150 - 1999
            ->assertSee('You save ৳151');

        $this->patch("/admin/products/{$combo->id}/published")->assertSessionHas('success');
        expect($combo->fresh()->is_published)->toBeTrue();
    });

    it('saves names, picks and the order, and removes a slot', function (): void {
        $first = ($this->makeSlot)('Pizza', $this->margherita);
        $second = ($this->makeSlot)('Drink', $this->cola);

        ($this->component)()
            ->set("rows.{$first->id}.name", 'Large pizza')->set("rows.{$first->id}.quantity", '3')->call('saveSlot', $first->id)->assertHasNoErrors()
            ->call('reorder', [(string) $second->id, (string) $first->id])->assertHasNoErrors();
        expect($this->combo->comboSlots()->orderBy('sort')->get()->map(fn (ComboSlotModel $slot): string => "{$slot->name} x{$slot->quantity}")->all())
            ->toBe(['Drink x1', 'Large pizza x3']);

        ($this->component)()->call('removeSlot', $second->id)->assertHasNoErrors();
        expect($this->combo->comboSlots()->pluck('id')->all())->toBe([$first->id]);
    });

    it('changes upcharge and default, and removes a choice', function (): void {
        $slot = ($this->makeSlot)('Pizza', $this->margherita, $this->pepperoni);
        [$margherita, $pepperoni] = $slot->choices()->orderBy('sort')->get()->all();

        ($this->component)()
            ->set("upcharges.{$pepperoni->id}", '100.50')->call('saveUpcharge', $slot->id, $pepperoni->id)->assertHasNoErrors()
            ->call('makeDefault', $slot->id, $pepperoni->id)->assertHasNoErrors()
            ->call('removeChoice', $slot->id, $margherita->id)->assertHasNoErrors();

        expect($slot->choices()->get()->map(fn (ComboChoiceModel $choice): array => [$choice->id, $choice->upcharge, $choice->is_default])->all())
            ->toBe([[$pepperoni->id, 10_050, true]]);
    });

    it('offers the sizes of the chosen category, and forgets the size when the category changes', function (): void {
        $slot = ($this->makeSlot)('Anything', $this->margherita);

        ($this->component)()
            ->set("bulk.{$slot->id}.categoryId", (string) $this->drinks->id)
            ->assertViewHas('sizes', fn (array $sizes): bool => $sizes[$slot->id] === ['1.5 L'])
            ->set("bulk.{$slot->id}.size", '1.5 L')
            ->set("bulk.{$slot->id}.categoryId", (string) $this->pizza->id)
            ->assertSet("bulk.{$slot->id}.size", '');
    });

    it('explains wrong input and saves nothing', function (): void {
        $slot = ($this->makeSlot)('Pizza', $this->margherita);

        ($this->component)()
            ->call('addSlot')->assertHasErrors('newSlot.name')
            ->set('newSlot.name', 'pizza')->call('addSlot')->assertHasErrors('newSlot.name')
            ->set('newSlot.name', 'Drink')->set('newSlot.quantity', '21')->call('addSlot')->assertHasErrors('newSlot.quantity')
            ->call('addChoice', $slot->id)->assertHasErrors("newChoice.{$slot->id}.variantId")
            ->set("newChoice.{$slot->id}.variantId", ($this->variantOf)($this->combo))->call('addChoice', $slot->id)->assertHasErrors("newChoice.{$slot->id}.variantId")
            ->set("newChoice.{$slot->id}.variantId", ($this->variantOf)($this->pepperoni))->set("newChoice.{$slot->id}.upcharge", '-5')->call('addChoice', $slot->id)->assertHasErrors("newChoice.{$slot->id}.upcharge")
            ->call('bulkAdd', $slot->id)->assertHasErrors(["bulk.{$slot->id}.categoryId", "bulk.{$slot->id}.size"]);

        expect(ComboSlotModel::query()->count())->toBe(1)->and(ComboChoiceModel::query()->count())->toBe(1);
    });

    it('keeps a combo on the site complete', function (): void {
        $slot = ($this->makeSlot)('Pizza', $this->margherita);
        $choice = $slot->choices()->firstOrFail();
        $this->combo->update(['is_published' => true]);

        ($this->component)()
            ->assertSee('This combo is on the site')
            ->call('removeChoice', $slot->id, $choice->id)->assertHasErrors("upcharges.{$choice->id}")
            ->call('removeSlot', $slot->id)->assertHasErrors("rows.{$slot->id}.name");

        expect($slot->choices()->count())->toBe(1);
    });

    it('does not touch a slot of another combo', function (): void {
        $slot = ($this->makeSlot)('Pizza', $this->margherita);
        $other = ProductModel::factory()->combo()->unpublished()->create();

        ($this->component)($other->id)->call('removeSlot', $slot->id)->assertHasErrors("rows.{$slot->id}.name");

        expect(ComboSlotModel::query()->whereKey($slot->id)->exists())->toBeTrue();
    });

    it('answers 404 for a normal product', function (): void {
        ($this->component)($this->margherita->id)->assertNotFound();
    });

    it('checks the gate on every action, not only on the page', function (): void {
        $slot = ($this->makeSlot)('Pizza', $this->margherita);
        $component = ($this->component)();

        $this->actingAs(User::factory()->staff()->create());

        $component->call('removeSlot', $slot->id)->assertForbidden();
    });
});
