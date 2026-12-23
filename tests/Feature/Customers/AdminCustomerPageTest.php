<?php

declare(strict_types=1);

use App\Modules\Customers\Application\DTOs\SaveAddressInput;
use App\Modules\Customers\Application\UseCases\Addresses\AddAddress;
use App\Modules\Identity\Application\UseCases\DeleteAccount;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use Tests\Unit\Ordering\Fakes\SampleOrder;

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->create());
    $this->customer = User::factory()->create(['name' => 'Nusrat Jahan', 'phone' => '01755555555', 'email' => 'nusrat@example.com']);
    app(AddAddress::class)->handle(new SaveAddressInput(null, $this->customer->id, 'Home', 'House 5', 'Banani', null, false));
    app(OrderRepository::class)->save(SampleOrder::placed('PZ-222222', userId: $this->customer->id));
    app(OrderRepository::class)->save(SampleOrder::placed('PZ-333333', userId: User::factory()->create()->id));
    $this->url = "/admin/customers/{$this->customer->id}";
});

it('shows contact, addresses and the orders of this customer only', function (): void {
    $this->get('/admin/customers')->assertOk()->assertSee($this->url);

    $this->get($this->url)->assertOk()
        ->assertSee('Nusrat Jahan')->assertSee('01755555555')->assertSee('nusrat@example.com')->assertSee('Active')
        ->assertSee('Home')->assertSee('House 5')
        ->assertSee('Orders (1)')->assertSee('PZ-222222')->assertSee('৳1,380')->assertSee('Pending')
        ->assertDontSee('PZ-333333');
});

it('blocks the customer and comes back to the page', function (): void {
    $this->from($this->url)->post("{$this->url}/block")->assertRedirect($this->url);

    $this->get($this->url)->assertSee('Blocked')->assertSee('Unblock');
});

it('has pages for many orders', function (): void {
    foreach (range(2, 9) as $i) {
        app(OrderRepository::class)->save(SampleOrder::placed("PZ-44444{$i}", userId: $this->customer->id));
        app(OrderRepository::class)->save(SampleOrder::placed("PZ-55555{$i}", userId: $this->customer->id));
    }

    $this->get($this->url)->assertSee('Orders (17)')->assertSee('PZ-555559')->assertDontSee('PZ-222222');
    $this->get("{$this->url}?page=2")->assertSee('PZ-222222')->assertDontSee('PZ-555559');
});

it('keeps the orders of a deleted customer', function (): void {
    app(DeleteAccount::class)->handle($this->customer->id);

    $this->get($this->url)->assertOk()
        ->assertSee('Deleted customer')->assertSee('No saved addresses.')->assertSee('PZ-222222')
        ->assertDontSee('nusrat@example.com')->assertDontSee('House 5')->assertDontSee("{$this->url}/block");
});

it('does not show accounts of staff or unknown ones', function (): void {
    $this->get('/admin/customers/'.User::factory()->superAdmin()->create()->id)->assertNotFound();
    $this->get('/admin/customers/'.User::factory()->staff()->create()->id)->assertNotFound();
    $this->get('/admin/customers/424242')->assertNotFound();
});
