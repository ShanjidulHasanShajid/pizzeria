<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\DTOs\ComboChoiceView;
use App\Modules\Catalog\Application\DTOs\ProductCard;
use App\Modules\Catalog\Application\Queries\SitemapQuery;
use App\Modules\Catalog\Application\Queries\StorefrontCatalogQuery;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Illuminate\Support\Facades\DB;
use Tests\Support\FamilyCombo;

beforeEach(function (): void {
    $this->app->instance(Clock::class, $this->clock = FrozenClock::at('2026-12-23 12:00'));
    $this->menu = new FamilyCombo;
    $this->query = app(StorefrontCatalogQuery::class);
    $this->names = fn (array $cards): array => array_map(fn (ProductCard $card): string => $card->name, $cards);
    $this->countQueries = function (Closure $work): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $work();

        return count(DB::getQueryLog());
    };
});

it('lists combos, whatever their category, with what they save', function (): void {
    ProductModel::factory()->giftBox()->create(['name' => 'Gift Combo', 'sort' => 1000]);
    ProductModel::factory()->combo()->unpublished()->create(['name' => 'Hidden Combo']);
    $combos = $this->query->combos();
    $savings = array_combine(($this->names)($combos), array_map(fn (ProductCard $card): int => $card->savings->poisha(), $combos));

    // 2 x 1250 + 420 - 2500; the gift box has nothing in it yet.
    expect($savings)->toBe(['Family Combo' => 42_000, 'Gift Combo' => 0])
        ->and(($this->names)($this->query->combos(1)))->toBe(['Family Combo'])
        ->and(($this->names)($this->query->giftBoxes()))->toBe(['Gift Combo'])
        ->and($this->query->productCardsForCategory($this->menu->margherita->category_id)[0]->savings->isZero())->toBeTrue();
});

it('reads one or many combos with the same number of queries', function (): void {
    $forOne = ($this->countQueries)(fn () => $this->query->combos());

    foreach (['Second', 'Third'] as $name) {
        $slot = ProductModel::factory()->combo()->create(['name' => $name])->comboSlots()->create(['name' => 'Pizza', 'quantity' => 1, 'sort' => 10]);
        $slot->choices()->create(['product_id' => $this->menu->pepperoni->id, 'variant_id' => $this->menu->pepperoni->variants()->firstOrFail()->id, 'upcharge' => 0, 'is_default' => true, 'sort' => 10]);
    }

    expect($this->query->combos())->toHaveCount(3)
        ->and(($this->countQueries)(fn () => $this->query->combos()))->toBe($forOne);
});

it('shows a limited offer only while it runs', function (string $now, bool $isShown): void {
    $this->menu->combo->update(['available_from' => '2026-12-24 10:00', 'available_until' => '2026-12-31 22:00', 'is_hot' => true]);
    $this->app->instance(Clock::class, FrozenClock::at($now));
    $query = app(StorefrontCatalogQuery::class);
    $slugs = array_column(app(SitemapQuery::class)->entries(), 'slug');

    expect($query->combos())->toHaveCount($isShown ? 1 : 0)
        ->and($query->hotProducts(8))->toHaveCount($isShown ? 1 : 0)
        ->and($query->search('Family', 8))->toHaveCount($isShown ? 1 : 0)
        ->and($query->productDetail('family-combo') !== null)->toBe($isShown)
        ->and($query->comboDetail($this->menu->combo->id) !== null)->toBe($isShown)
        ->and(in_array('family-combo', $slugs, true))->toBe($isShown)
        // The cart must be able to say that the offer is over, not that the combo is unknown.
        ->and($query->pricingFacts($this->menu->combo->id)?->isVisible)->toBeTrue();
})->with([
    'before' => ['2026-12-24 09:59:59', false],
    'first moment' => ['2026-12-24 10:00:00', true],
    'last moment' => ['2026-12-31 22:00:00', true],
    'after' => ['2026-12-31 22:00:01', false],
]);

it('reads the slots with everything that can be picked', function (): void {
    $detail = $this->query->comboDetail($this->menu->combo->id);
    $describe = fn (ComboChoiceView $choice): string => "{$choice->productName} {$choice->variantLabel} {$choice->upcharge->poisha()}".($choice->isDefault ? ' default' : '');

    expect($detail?->bundlePrice->poisha())->toBe(250_000)
        ->and(array_map(fn ($slot): array => [$slot->name, $slot->quantity, array_map($describe, $slot->choices)], $detail->slots))->toBe([
            ['Pizzas', 2, ['Margherita Large 0 default', 'Pepperoni Large 10000']],
            ['Wings', 1, ['Wings 6 pcs 0 default']],
        ]);
});

it('leaves out items that are not on the menu and marks those that are sold out', function (Closure $change, array $expected): void {
    $change($this->menu);
    $pizzas = $this->query->comboDetail($this->menu->combo->id)?->slots[0];

    expect(array_map(fn (ComboChoiceView $choice): array => [$choice->productName, $choice->isAvailable], $pizzas->choices))->toBe($expected);
})->with([
    'hidden' => [fn (FamilyCombo $menu) => $menu->pepperoni->update(['is_published' => false]), [['Margherita', true]]],
    'deleted' => [fn (FamilyCombo $menu) => $menu->pepperoni->delete(), [['Margherita', true]]],
    'size deleted' => [fn (FamilyCombo $menu) => $menu->pepperoni->variants()->firstOrFail()->delete(), [['Margherita', true]]],
    'sold out' => [fn (FamilyCombo $menu) => $menu->pepperoni->update(['is_available' => false]), [['Margherita', true], ['Pepperoni', false]]],
    'size sold out' => [fn (FamilyCombo $menu) => $menu->pepperoni->variants()->update(['is_available' => false]), [['Margherita', true], ['Pepperoni', false]]],
]);

it('has no slots for a normal product or a hidden combo', function (): void {
    expect($this->query->comboDetail($this->menu->margherita->id))->toBeNull()
        ->and($this->query->comboDetail(424242))->toBeNull();

    $this->menu->combo->update(['is_published' => false]);
    expect($this->query->comboDetail($this->menu->combo->id))->toBeNull();
});

it('takes as long as its slowest item', function (): void {
    expect($this->query->productDetail('family-combo')?->leadTimeLabel)->toBe('Ready in about 40 min')
        ->and($this->query->productDetail('family-combo')?->savings->poisha())->toBe(42_000);
});
