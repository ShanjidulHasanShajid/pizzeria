<?php

declare(strict_types=1);

use App\Modules\Customization\Application\DTOs\ConfigurableChoice;
use App\Modules\Customization\Application\Queries\ComboConfigurationQuery;
use App\Modules\Customization\Domain\Entities\Option;
use App\Modules\Customization\Domain\Entities\OptionGroup;
use App\Modules\Customization\Domain\Entities\ProductOptionGroup;
use App\Modules\Customization\Domain\Repositories\OptionGroupRepository;
use App\Modules\Customization\Domain\Repositories\ProductOptionGroupRepository;
use App\Modules\Customization\Domain\ValueObjects\SelectionRules;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use Illuminate\Support\Facades\DB;
use Tests\Support\FamilyCombo;

beforeEach(function (): void {
    $this->menu = new FamilyCombo;
    $this->query = app(ComboConfigurationQuery::class);
    $this->attach = function (int $productId, string $title, SelectionRules $rules): void {
        $group = OptionGroup::create($title, $title, SortOrder::fromInt(50));
        $group->addOption(Option::withFlatPrice('Something', Money::fromTaka(50), SortOrder::first()));
        $id = app(OptionGroupRepository::class)->save($group);
        app(ProductOptionGroupRepository::class)->save(ProductOptionGroup::attach($productId, $id, $rules, SortOrder::fromInt(50)));
    };
});

it('gives every choice its required options only', function (): void {
    ($this->attach)($this->menu->wings->id, 'Extra dips', SelectionRules::upTo(3));
    [$pizzas, $wings] = $this->query->forCombo($this->menu->combo->id)->slots;

    expect($pizzas->quantity)->toBe(2)
        ->and(array_map(fn (ConfigurableChoice $choice): array => [$choice->label(), count($choice->groups)], $pizzas->choices))
        ->toBe([['Margherita, Large', 0], ['Pepperoni, Large', 0]])
        ->and(array_column($wings->choices[0]->groups, 'title'))->toBe(['Flavour'])
        ->and(array_column($wings->choices[0]->groups[0]->options, 'name'))->toBe(['BBQ', 'Truffle']);
});

it('needs the same number of queries however many choices have options', function (): void {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->query->forCombo($this->menu->combo->id);

        return count(DB::getQueryLog());
    };
    $before = $count();
    ($this->attach)($this->menu->margherita->id, 'Crust', SelectionRules::exactlyOne());
    ($this->attach)($this->menu->pepperoni->id, 'Crust 2', SelectionRules::exactlyOne());

    expect($count())->toBe($before);
});

it('knows nothing about a combo that customers cannot see', function (): void {
    $this->menu->combo->update(['is_published' => false]);

    expect($this->query->forCombo($this->menu->combo->id))->toBeNull()
        ->and($this->query->forCombo(424242))->toBeNull();
});
