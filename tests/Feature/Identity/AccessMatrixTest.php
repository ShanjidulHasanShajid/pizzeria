<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;

/*
| Columns: role (null = guest), URL, expected status. 302 for a guest means "sent to the login page".
*/
it('applies the access matrix', function (?string $role, string $uri, int $status): void {
    if ($role !== null) {
        $this->actingAs(User::factory()->state(['role' => UserRole::from($role)])->create());
    }

    $this->get($uri)->assertStatus($status);
})->with([
    // guest
    [null, '/admin', 302],
    [null, '/admin/admin-users', 302],
    [null, '/admin/customers', 302],
    [null, '/account', 302],
    // customer
    ['customer', '/admin', 403],
    ['customer', '/admin/admin-users', 403],
    ['customer', '/admin/customers', 403],
    ['customer', '/account', 200],
    // staff: orders area only
    ['staff', '/admin', 200],
    ['staff', '/admin/admin-users', 403],
    ['staff', '/admin/customers', 403],
    ['staff', '/account', 200],
    // admin: everything except admin users
    ['admin', '/admin', 200],
    ['admin', '/admin/admin-users', 403],
    ['admin', '/admin/customers', 200],
    ['admin', '/account', 200],
    // super admin: everything
    ['super_admin', '/admin', 200],
    ['super_admin', '/admin/admin-users', 200],
    ['super_admin', '/admin/customers', 200],
    ['super_admin', '/account', 200],
    // catalog (Phase 7): admins and super admins only
    [null, '/admin/kitchen-stations', 302],
    ['customer', '/admin/kitchen-stations', 403],
    ['staff', '/admin/kitchen-stations', 403],
    ['admin', '/admin/kitchen-stations', 200],
    ['super_admin', '/admin/kitchen-stations', 200],
    [null, '/admin/size-tiers', 302],
    ['customer', '/admin/size-tiers', 403],
    ['staff', '/admin/size-tiers', 403],
    ['admin', '/admin/size-tiers', 200],
    ['super_admin', '/admin/size-tiers', 200],
    [null, '/admin/tags', 302],
    ['customer', '/admin/tags', 403],
    ['staff', '/admin/tags', 403],
    ['admin', '/admin/tags', 200],
    ['super_admin', '/admin/tags', 200],
    [null, '/admin/categories', 302],
    ['customer', '/admin/categories', 403],
    ['staff', '/admin/categories', 403],
    ['admin', '/admin/categories', 200],
    ['super_admin', '/admin/categories', 200],
    [null, '/admin/products', 302],
    ['customer', '/admin/products', 403],
    ['staff', '/admin/products', 403],
    ['admin', '/admin/products', 200],
    ['super_admin', '/admin/products', 200],
    [null, '/admin/trash', 302],
    ['customer', '/admin/trash', 403],
    ['staff', '/admin/trash', 403],
    ['admin', '/admin/trash', 200],
    ['super_admin', '/admin/trash', 200],
    [null, '/admin/option-groups', 302],
    ['customer', '/admin/option-groups', 403],
    ['staff', '/admin/option-groups', 403],
    ['admin', '/admin/option-groups', 200],
    ['super_admin', '/admin/option-groups', 200],
    // sold out today (decision 36): kitchen staff too
    [null, '/admin/option-availability', 302],
    ['customer', '/admin/option-availability', 403],
    ['staff', '/admin/option-availability', 200],
    ['admin', '/admin/option-availability', 200],
    ['super_admin', '/admin/option-availability', 200],
    // settings (Phase 9): admins and super admins only
    [null, '/admin/settings', 302],
    ['customer', '/admin/settings', 403],
    ['staff', '/admin/settings', 403],
    ['admin', '/admin/settings', 200],
    ['super_admin', '/admin/settings', 200],
    // home page content (Phase 9)
    [null, '/admin/home', 302],
    ['customer', '/admin/home', 403],
    ['staff', '/admin/home', 403],
    ['admin', '/admin/home', 200],
    ['super_admin', '/admin/home', 200],
    [null, '/admin/navigation', 302],
    ['customer', '/admin/navigation', 403],
    ['staff', '/admin/navigation', 403],
    ['admin', '/admin/navigation', 200],
    ['super_admin', '/admin/navigation', 200],
    [null, '/admin/locations', 302],
    ['customer', '/admin/locations', 403],
    ['staff', '/admin/locations', 403],
    ['admin', '/admin/locations', 200],
    ['super_admin', '/admin/locations', 200],
    // delivery zones (Phase 12)
    [null, '/admin/delivery-zones', 302],
    ['customer', '/admin/delivery-zones', 403],
    ['staff', '/admin/delivery-zones', 403],
    ['admin', '/admin/delivery-zones', 200],
    ['super_admin', '/admin/delivery-zones', 200],
    // orders (Phase 13): staff too
    [null, '/admin/orders', 302],
    ['customer', '/admin/orders', 403],
    ['staff', '/admin/orders', 200],
    ['admin', '/admin/orders', 200],
    ['super_admin', '/admin/orders', 200],
    // account (Phase 14)
    [null, '/account/orders', 302],
    ['customer', '/account/orders', 200],
    [null, '/account/addresses', 302],
    ['customer', '/account/addresses', 200],
    [null, '/account/pizzas', 302],
    ['customer', '/account/pizzas', 200],
    [null, '/account/profile', 302],
    ['customer', '/account/profile', 200],
]);

it('shows the page of a customer to admins only', function (?string $role, int $status): void {
    $customer = User::factory()->create();

    if ($role !== null) {
        $this->actingAs(User::factory()->state(['role' => UserRole::from($role)])->create());
    }

    $this->get("/admin/customers/{$customer->id}")->assertStatus($status);
})->with([[null, 302], ['customer', 403], ['staff', 403], ['admin', 200], ['super_admin', 200]]);

it('sends a guest who opens the admin area to the login page', function (): void {
    $this->get('/admin')->assertRedirect('/login');
});

it('shows the branded 403 page to a customer', function (): void {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden()->assertSee('Access denied');
});

it('hides sidebar sections the user cannot open', function (): void {
    $this->actingAs(User::factory()->staff()->create())->get('/admin')
        ->assertOk()->assertSee('Orders')->assertDontSee('Admin Users')->assertDontSee('Delivery Zones');

    $this->actingAs(User::factory()->admin()->create())->get('/admin')
        ->assertOk()->assertSee('Customers')->assertSee('Delivery Zones')->assertDontSee('Admin Users');

    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin')
        ->assertOk()->assertSee('Admin Users');
});

it('refuses state-changing admin requests from the wrong roles', function (): void {
    $victim = User::factory()->create();

    $this->actingAs(User::factory()->staff()->create());
    $this->post("/admin/customers/{$victim->id}/block")->assertForbidden();
    $this->post("/admin/admin-users/{$victim->id}/block")->assertForbidden();

    expect($victim->fresh()->is_blocked)->toBeFalse();
});
