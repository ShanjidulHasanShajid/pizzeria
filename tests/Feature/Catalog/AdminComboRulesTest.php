<?php

declare(strict_types=1);

use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;

beforeEach(function (): void {
    $this->actingAs(User::factory()->superAdmin()->create());
});

it('does not publish a combo without slots and says why', function (): void {
    $combo = ProductModel::factory()->combo()->unpublished()->create();

    $this->from('/admin/products')->patch(route('admin.products.toggle-published', $combo->id))
        ->assertRedirect('/admin/products')
        ->assertSessionHas('error', 'A combo needs at least one slot before it can be on the site.');

    expect($combo->fresh()->is_published)->toBeFalse();
});

it('marks only the open page in the side menu', function (string $url, string $label): void {
    $html = $this->get($url)->assertOk()->getContent();

    preg_match('#<aside.*?</aside>#s', (string) $html, $sidebar);
    preg_match_all('#<a [^>]*aria-current="page"[^>]*>\s*([^<]+?)\s*(?:<|$)#s', $sidebar[0], $active);
    expect($active[1])->toBe([$label]);
})->with([
    ['/admin', 'Dashboard'],
    ['/admin/products', 'Products'],
    ['/admin/products/create', 'Products'],
    ['/admin/ui-kit', 'UI kit'],
]);
