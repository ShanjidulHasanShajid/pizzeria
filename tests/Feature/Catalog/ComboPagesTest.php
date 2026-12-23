<?php

declare(strict_types=1);

use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Content\Domain\Repositories\SettingsRepository;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Tests\Support\FamilyCombo;

it('shows all combos with what they save on the meal deals page', function (): void {
    new FamilyCombo;

    $this->get('/meal-deals')->assertOk()
        ->assertSee('<title>Meal deals', false)
        ->assertSeeInOrder(['Meal deals', 'Family Combo', '৳2,500', 'You save ৳420', 'Customize combo'])
        ->assertSee('href="'.url('/product/family-combo').'"', false)
        ->assertDontSee('Margherita');
});

it('shows only gift boxes on the gift boxes page', function (): void {
    new FamilyCombo;
    $this->get('/gift-boxes')->assertOk()->assertSee('Nothing here yet')->assertDontSee('Family Combo');

    ProductModel::factory()->giftBox()->create(['name' => 'Birthday Box']);
    $this->get('/gift-boxes')->assertOk()->assertSee('Birthday Box')->assertDontSee('Family Combo')->assertDontSee('You save');
});

it('says so when there are no combos', function (): void {
    $this->get('/meal-deals')->assertOk()->assertSee('Nothing here yet')->assertSee('Browse the menu');
});

it('shows the combos of a category with what they save', function (): void {
    $menu = new FamilyCombo;

    $this->get("/menu/{$menu->combo->category->slug}")->assertOk()->assertSeeInOrder(['Family Combo', 'You save ৳420']);
});

it('has a page with the picker for every combo', function (): void {
    $menu = new FamilyCombo;

    $this->get('/product/family-combo')->assertOk()
        ->assertSeeInOrder(['Family Combo', 'Ready in about 40 min', 'You save ৳420', 'Pizzas', 'Wings', 'Add to cart'])
        ->assertSeeLivewire('customization.combo-configurator')
        ->assertDontSee('Gift box');

    $menu->combo->update(['is_giftable' => true]);
    $this->get('/product/family-combo')->assertSee('Gift box');

    $menu->combo->update(['is_available' => false]);
    $this->get('/product/family-combo')->assertOk()->assertSee('sold out right now')->assertDontSeeLivewire('customization.combo-configurator');
});

it('takes a limited offer off the site when it is over', function (): void {
    $this->app->instance(Clock::class, $clock = FrozenClock::at('2026-12-31 21:59'));
    (new FamilyCombo)->combo->update(['available_until' => '2026-12-31 22:00']);
    $this->get('/meal-deals')->assertSee('Family Combo');

    $clock->advance('+2 minutes');
    $this->get('/meal-deals')->assertOk()->assertDontSee('Family Combo');
    $this->get('/product/family-combo')->assertNotFound();
});

it('is known to search engines', function (): void {
    $this->get('/sitemap.xml')->assertOk()->assertSee(url('/meal-deals'))->assertSee(url('/gift-boxes'));
});

it('has a strip with up to three combos on the home page, with the title of the admin', function (): void {
    $this->get('/')->assertDontSee('Meal deals for you');
    app(SettingsRepository::class)->save(['combos_strip_title' => 'Meal deals for you']);
    $this->get('/')->assertDontSee('Meal deals for you'); // no combos yet

    (new FamilyCombo)->combo->update(['sort' => 1]);
    foreach (['Second', 'Third', 'Fourth'] as $index => $name) {
        ProductModel::factory()->combo()->create(['name' => "{$name} Combo", 'sort' => $index + 2]);
    }
    $this->get('/')->assertSeeInOrder(['Meal deals for you', 'Family Combo', 'You save ৳420', 'Second Combo', 'Third Combo'])->assertDontSee('Fourth Combo');

    app(SettingsRepository::class)->save(['combos_strip_title' => '']);
    $this->get('/')->assertDontSee('Family Combo');
});
