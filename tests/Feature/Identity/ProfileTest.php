<?php

declare(strict_types=1);

use App\Modules\Cart\Infrastructure\Persistence\Models\Cart as CartModel;
use App\Modules\Customers\Infrastructure\Persistence\Models\Address as AddressModel;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Unit\Ordering\Fakes\SampleOrder;

/*
| Rahim, whose password is "password" (UserFactory).
*/
beforeEach(function (): void {
    Cache::flush();
    $this->user = User::factory()->create(['name' => 'Rahim', 'email' => 'rahim@example.com', 'phone' => '01712345678']);
    $this->actingAs($this->user);
    $this->profile = fn (array $changes = []): array => [...['name' => 'Rahim', 'email' => 'rahim@example.com', 'phone' => '01712345678'], ...$changes];
});

it('changes name and phone without the password', function (): void {
    $this->get('/account/profile')->assertOk()->assertSee('rahim@example.com')->assertSee('Delete my account');

    $this->put('/account/profile', ($this->profile)(['name' => 'Rahim Khan', 'phone' => '+880 1812-345678']))
        ->assertRedirect('/account/profile')->assertSessionHasNoErrors();

    expect($this->user->fresh())->name->toBe('Rahim Khan')->phone->toBe('01812345678');
});

it('asks for the password before it changes the email', function (string $password, bool $isChanged): void {
    $response = $this->put('/account/profile', ($this->profile)(['email' => 'New@Example.com', 'email_password' => $password]));

    $isChanged ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('email_password');
    expect($this->user->fresh()->email)->toBe($isChanged ? 'new@example.com' : 'rahim@example.com')
        ->and(session()->getOldInput('email_password'))->toBeNull();
})->with([['', false], ['wrong-password1', false], ['password', true]]);

it('refuses the email and phone of another account', function (): void {
    $other = User::factory()->create();

    $this->put('/account/profile', ($this->profile)(['email' => $other->email, 'phone' => $other->phone, 'email_password' => 'password']))
        ->assertSessionHasErrors(['email', 'phone']);
});

it('cannot change role or block state through the form', function (): void {
    $this->put('/account/profile', ($this->profile)(['role' => 'super_admin', 'is_blocked' => '1', 'id' => 1]));

    expect($this->user->fresh())->isSuperAdmin()->toBeFalse()->is_blocked->toBeFalse();
});

it('changes the password only with the current one', function (): void {
    $form = ['current_password' => 'wrong', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'];
    $this->put('/account/profile/password', $form)->assertSessionHasErrors('current_password');
    $this->put('/account/profile/password', [...$form, 'current_password' => 'password', 'password_confirmation' => 'other'])->assertSessionHasErrors('password');
    expect(Hash::check('password', $this->user->fresh()->password))->toBeTrue();

    $this->put('/account/profile/password', [...$form, 'current_password' => 'password'])->assertRedirect('/account/profile')->assertSessionHasNoErrors();
    expect(Hash::check('new-secret-1', $this->user->fresh()->password))->toBeTrue();
    $this->get('/account/profile')->assertOk();
});

it('stops somebody who tries many passwords', function (): void {
    foreach (range(1, 10) as $try) {
        $this->delete('/account/profile', ['delete_password' => "guess-{$try}"])->assertSessionHasErrors('delete_password');
    }

    $this->delete('/account/profile', ['delete_password' => 'password'])->assertTooManyRequests();
    $this->assertNotSoftDeleted($this->user);
});

describe('deleting the account', function (): void {
    it('removes the personal data and keeps the orders', function (): void {
        $order = SampleOrder::placed('PZ-222222', userId: $this->user->id);
        app(OrderRepository::class)->save($order);
        $this->post('/account/addresses', ['label' => 'Home', 'address' => 'House 5']);
        $cart = new CartModel;
        $cart->forceFill(['user_id' => $this->user->id])->save();
        DB::table('password_reset_tokens')->insert(['email' => 'rahim@example.com', 'token' => 'x', 'created_at' => now()]);

        $oldToken = $this->user->remember_token; // signing out changes the object, too

        $this->delete('/account/profile', ['delete_password' => 'password'])->assertRedirect('/')->assertSessionHas('success');

        $this->assertGuest();
        $row = User::withTrashed()->findOrFail($this->user->id);
        expect($row->trashed())->toBeTrue()
            ->and($row->name)->toBe('Deleted customer')
            ->and($row->email)->toBe("deleted-{$row->id}@example.invalid")
            ->and($row->phone)->toBeNull()
            ->and($row->remember_token)->not->toBe($oldToken)
            ->and(AddressModel::withTrashed()->count())->toBe(0)
            ->and(Hash::check('password', $row->password))->toBeFalse()
            ->and(CartModel::query()->count())->toBe(0)
            ->and(DB::table('password_reset_tokens')->count())->toBe(0);

        $kept = app(OrderRepository::class)->findByNumber(OrderNumber::fromString('PZ-222222'));
        expect($kept->customer()->name)->toBe('Rahim')
            ->and($kept->userId())->toBe($this->user->id)
            ->and($kept->totals()->total->poisha())->toBe(138_000);
    });

    it('ends the login, and the email and phone can be used again', function (): void {
        $this->delete('/account/profile', ['delete_password' => 'password']);

        $this->post('/login', ['email' => 'rahim@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post('/register', ['name' => 'Rahim', 'email' => 'rahim@example.com', 'phone' => '01712345678', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])
            ->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->get('/account/orders')->assertOk()->assertSee('No orders yet');
    });

    it('needs the right password', function (): void {
        $this->delete('/account/profile')->assertSessionHasErrors('delete_password');
        $this->assertNotSoftDeleted($this->user);
        $this->assertAuthenticated();
    });

    it('is not for staff', function (): void {
        $this->actingAs($staff = User::factory()->staff()->create());

        $this->get('/account/profile')->assertOk()->assertDontSee('Delete my account');
        $this->from('/account/profile')->delete('/account/profile', ['delete_password' => 'password'])->assertRedirect('/account/profile')->assertSessionHas('error');
        $this->assertNotSoftDeleted($staff);
    });
});
