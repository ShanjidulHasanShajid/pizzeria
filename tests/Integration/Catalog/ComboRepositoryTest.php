<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\DTOs\CatalogItemInput;
use App\Modules\Catalog\Application\UseCases\Products\DuplicateProduct;
use App\Modules\Catalog\Application\UseCases\Products\ForceDeleteProduct;
use App\Modules\Catalog\Domain\Entities\ComboChoice;
use App\Modules\Catalog\Domain\Entities\ComboSlot;
use App\Modules\Catalog\Domain\Exceptions\CatalogItemInUse;
use App\Modules\Catalog\Domain\Repositories\ProductRepository;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Shared\Domain\ValueObjects\DateRange;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;
use Illuminate\Support\Facades\DB;

/*
| A saved, unpublished combo: "Pizzas" (2 picks: Margherita by default, Pepperoni +৳100) and "Drink" (1 pick: Cola).
*/
beforeEach(function (): void {
    $this->repository = app(ProductRepository::class);
    $this->item = fn (string $name): int => ProductModel::factory()->create(['name' => $name])->id;
    $this->choice = function (int $productId, int $upchargeTaka = 0): ComboChoice {
        $product = $this->repository->find($productId) ?? throw new RuntimeException('No such product.');

        return ComboChoice::of($product, (int) $product->defaultVariant()->id(), Money::fromTaka($upchargeTaka));
    };
    [$this->margherita, $this->pepperoni, $this->cola] = array_map($this->item, ['Margherita', 'Pepperoni', 'Cola']);

    $this->comboId = ProductModel::factory()->combo()->unpublished()->create(['name' => 'Family Combo'])->id;
    $pizzas = ComboSlot::create('Pizzas', Quantity::of(2));
    $pizzas->addChoice(($this->choice)($this->margherita));
    $pizzas->addChoice(($this->choice)($this->pepperoni, 100));
    $drink = ComboSlot::create('Drink', Quantity::of(1));
    $drink->addChoice(($this->choice)($this->cola));
    $combo = $this->repository->find($this->comboId);
    $combo->addSlot($pizzas);
    $combo->addSlot($drink);
    $this->repository->save($combo);

    /** @return list<string> "Pizzas x2: Margherita*, Pepperoni +100" */
    $this->describe = fn (int $id): array => array_map(fn (ComboSlot $slot): string => "{$slot->name()} x{$slot->quantity()->value()}: ".implode(', ', array_map(
        fn (ComboChoice $choice): string => ProductModel::withTrashed()->findOrFail($choice->productId())->name
            .($choice->isDefault() ? '*' : '').($choice->upcharge()->isZero() ? '' : ' +'.intdiv($choice->upcharge()->poisha(), 100)),
        $slot->choices(),
    )), $this->repository->find($id)->slots());
});

it('saves a combo with slots and choices and loads it back', function (): void {
    expect(($this->describe)($this->comboId))->toBe(['Pizzas x2: Margherita*, Pepperoni +100', 'Drink x1: Cola*'])
        ->and($this->repository->find($this->margherita)->slots())->toBe([]);
});

it('keeps the ids of slots and choices, because carts remember them', function (): void {
    $ids = fn (): array => [DB::table('combo_slots')->orderBy('id')->pluck('id')->all(), DB::table('combo_choices')->orderBy('id')->pluck('id')->all()];
    $before = $ids();
    $combo = $this->repository->find($this->comboId);
    [$pizzas, $drink] = $combo->slots();

    $combo->changeSlot($pizzas->id(), 'Large pizzas', Quantity::of(3));
    $combo->setDefaultSlotChoice($pizzas->id(), $pizzas->choices()[1]->id());
    $combo->reorderSlots([$drink->id(), $pizzas->id()]);
    $this->repository->save($combo);

    expect(($this->describe)($this->comboId))->toBe(['Drink x1: Cola*', 'Large pizzas x3: Margherita, Pepperoni* +100'])
        ->and($ids())->toBe($before);
});

it('deletes removed slots and choices, and takes the same item back in the same save', function (): void {
    $combo = $this->repository->find($this->comboId);
    [$pizzas, $drink] = $combo->slots();

    $combo->removeSlot($drink->id());
    $combo->removeSlotChoice($pizzas->id(), $pizzas->choices()[0]->id());
    $combo->addSlotChoice($pizzas->id(), ($this->choice)($this->margherita, 50));
    $this->repository->save($combo);

    expect(($this->describe)($this->comboId))->toBe(['Pizzas x2: Pepperoni* +100, Margherita +50']);
    $this->assertDatabaseCount('combo_choices', 2);
});

it('saves the dates of a limited offer and removes them again', function (): void {
    $combo = $this->repository->find($this->comboId);
    $combo->limitTo(DateRange::between(new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2026-12-31 23:59:59')));
    $this->repository->save($combo);

    $loaded = $this->repository->find($this->comboId);
    expect($loaded->availability()->start()?->format('Y-m-d H:i:s'))->toBe('2026-12-01 00:00:00')
        ->and($loaded->availability()->end()?->format('Y-m-d H:i:s'))->toBe('2026-12-31 23:59:59');

    $loaded->limitTo(DateRange::always());
    $this->repository->save($loaded);
    $this->assertDatabaseHas('products', ['id' => $this->comboId, 'available_from' => null, 'available_until' => null]);
});

it('copies slots, dates and the gift flag when a combo is duplicated', function (): void {
    $combo = $this->repository->find($this->comboId);
    $combo->limitTo(DateRange::between(null, new DateTimeImmutable('2026-12-31 23:59:59')));
    $combo->markGiftable();
    $combo->publish();
    $this->repository->save($combo);

    $copyId = app(DuplicateProduct::class)->handle(new CatalogItemInput($this->comboId));
    $copy = $this->repository->find($copyId);

    expect(($this->describe)($copyId))->toBe(($this->describe)($this->comboId))
        ->and($copy->slots()[0]->id())->not->toBe($this->repository->find($this->comboId)->slots()[0]->id())
        ->and($copy->availability()->end()?->format('Y-m-d'))->toBe('2026-12-31')
        ->and($copy->isGiftable())->toBeTrue()
        ->and($copy->isPublished())->toBeFalse();
});

it('keeps an item of a combo from being deleted forever, but not from the Trash', function (): void {
    $forceDelete = fn (int $id) => app(ForceDeleteProduct::class)->handle(new CatalogItemInput($id));
    $this->repository->delete($this->cola);

    expect(($this->describe)($this->comboId)[1])->toBe('Drink x1: Cola*')
        ->and(fn () => $forceDelete($this->cola))->toThrow(CatalogItemInUse::class, 'choice in a combo');

    $this->repository->delete($this->comboId); // the combo in the Trash still counts
    expect(fn () => $forceDelete($this->cola))->toThrow(CatalogItemInUse::class);

    $forceDelete($this->comboId);
    $forceDelete($this->cola);
    $this->assertDatabaseCount('combo_slots', 0);
    $this->assertDatabaseCount('combo_choices', 0);
    $this->assertDatabaseMissing('products', ['id' => $this->cola]);
});

it('needs the same number of queries for one combo as for three', function (): void {
    $copies = [$this->comboId];
    $count = function (array $ids): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->repository->findByIds($ids);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    $one = $count($copies);

    for ($i = 0; $i < 2; $i++) {
        $copies[] = app(DuplicateProduct::class)->handle(new CatalogItemInput($this->comboId));
    }

    expect($count($copies))->toBe($one)->toBe(6);
});
