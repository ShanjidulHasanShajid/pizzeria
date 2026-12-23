<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Cart\Application\DTOs\AddComboToCartInput;
use App\Modules\Cart\Application\DTOs\ComboPickInput;
use App\Modules\Cart\Application\UseCases\AddComboToCart;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Category;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ComboSlot;
use App\Modules\Catalog\Infrastructure\Persistence\Models\KitchenStation;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ProductVariant;
use App\Modules\Customization\Domain\Entities\Option;
use App\Modules\Customization\Domain\Entities\OptionGroup;
use App\Modules\Customization\Domain\Entities\ProductOptionGroup;
use App\Modules\Customization\Domain\Repositories\OptionGroupRepository;
use App\Modules\Customization\Domain\Repositories\ProductOptionGroupRepository;
use App\Modules\Customization\Domain\ValueObjects\SelectionRules;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;

/**
 * A real combo in the test database. "Family Combo", bundle price ৳2,500, in the category "Meal Deals":
 * - "Pizzas", 2 picks: Margherita (default) or Pepperoni (+৳100), Large, from the Oven, 25 minutes
 * - "Wings", 1 pick: Wings 6 pcs from the Fryer, 40 minutes, with a required flavour: BBQ (৳0) or Truffle (+৳30)
 */
final class FamilyCombo
{
    public readonly Product $combo;

    public readonly Product $margherita;

    public readonly Product $pepperoni;

    public readonly Product $wings;

    public readonly ComboSlot $pizzas;

    public readonly ComboSlot $sides;

    /** @var array<string, int> */
    private array $choiceIds = [];

    private int $flavourId;

    /** @var array<string, int> */
    private array $flavourIds = [];

    public function __construct()
    {
        $oven = Category::factory()->for(KitchenStation::factory()->create(['name' => 'Oven']))->create(['name' => 'Pizza']);
        $fryer = Category::factory()->for(KitchenStation::factory()->create(['name' => 'Fryer']))->create(['name' => 'Sides']);
        $packing = Category::factory()->for(KitchenStation::factory()->create(['name' => 'Packing']))->create(['name' => 'Meal Deals']);

        $this->margherita = $this->product($oven, 'Margherita', 'Large', 1250, 25);
        $this->pepperoni = $this->product($oven, 'Pepperoni', 'Large', 1450, 25);
        $this->wings = $this->product($fryer, 'Wings', '6 pcs', 420, 40);
        $this->combo = Product::factory()->combo()->for($packing)
            ->has(ProductVariant::factory()->asDefault()->state(['label' => 'Bundle', 'price' => 250_000]), 'variants')
            ->create(['name' => 'Family Combo', 'slug' => 'family-combo']);

        $this->pizzas = $this->combo->comboSlots()->create(['name' => 'Pizzas', 'quantity' => 2, 'sort' => 10]);
        $this->sides = $this->combo->comboSlots()->create(['name' => 'Wings', 'quantity' => 1, 'sort' => 20]);
        $this->choice($this->pizzas, $this->margherita, 0, true);
        $this->choice($this->pizzas, $this->pepperoni, 100);
        $this->choice($this->sides, $this->wings, 0, true);
        $this->flavours();
    }

    public function choiceId(string $item): int
    {
        return $this->choiceIds[$item];
    }

    /** The option group "Flavour" of the wings. */
    public function flavourGroupId(): int
    {
        return $this->flavourId;
    }

    public function flavourId(string $name): int
    {
        return $this->flavourIds[$name];
    }

    /**
     * @param  list<string>  $pizzas  names
     */
    public function input(array $pizzas = ['Margherita', 'Margherita'], string $flavour = 'BBQ', ?string $note = null, int $quantity = 1): AddComboToCartInput
    {
        return new AddComboToCartInput($this->combo->id, [
            ...array_map(fn (string $pizza): ComboPickInput => new ComboPickInput($this->pizzas->id, $this->choiceIds[$pizza]), $pizzas),
            new ComboPickInput($this->sides->id, $this->choiceIds['Wings'], [$this->flavourId => [$this->flavourIds[$flavour]]]),
        ], $note, $quantity);
    }

    /**
     * @param  list<string>  $pizzas  names
     */
    public function addToCart(array $pizzas = ['Margherita', 'Margherita'], string $flavour = 'BBQ', ?string $note = null, int $quantity = 1): void
    {
        app(AddComboToCart::class)->handle($this->input($pizzas, $flavour, $note, $quantity));
    }

    private function product(Category $category, string $name, string $size, int $taka, int $minutes): Product
    {
        return Product::factory()->for($category)
            ->has(ProductVariant::factory()->asDefault()->state(['label' => $size, 'price' => $taka * 100]), 'variants')
            ->create(['name' => $name, 'lead_time_minutes' => $minutes]);
    }

    private function choice(ComboSlot $slot, Product $item, int $upchargeTaka, bool $isDefault = false): void
    {
        $this->choiceIds[$item->name] = $slot->choices()->create([
            'product_id' => $item->id, 'variant_id' => $item->variants()->firstOrFail()->id,
            'upcharge' => $upchargeTaka * 100, 'is_default' => $isDefault, 'sort' => $isDefault ? 10 : 20,
        ])->id;
    }

    private function flavours(): void
    {
        $groups = app(OptionGroupRepository::class);
        $flavour = OptionGroup::create('Wing flavours', 'Flavour', SortOrder::first());
        $flavour->addOption(Option::withFlatPrice('BBQ', Money::zero(), SortOrder::first()));
        $flavour->addOption(Option::withFlatPrice('Truffle', Money::fromTaka(30), SortOrder::fromInt(20)));
        $this->flavourId = $groups->save($flavour);

        foreach ($groups->find($this->flavourId)?->options() ?? [] as $option) {
            $this->flavourIds[$option->name()] = (int) $option->id();
        }

        app(ProductOptionGroupRepository::class)->save(
            ProductOptionGroup::attach($this->wings->id, $this->flavourId, SelectionRules::exactlyOne(), SortOrder::first()),
        );
    }
}
