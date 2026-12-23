<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Events\AccountDeleted;
use App\Modules\Identity\Application\UseCases\DeleteAccount;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Exceptions\UserProtected;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Tests\Unit\Identity\InMemoryUserRepository;
use Tests\Unit\Identity\PassThroughTransactionManager;
use Tests\Unit\Ordering\Fakes\RecordingPublisher;

beforeEach(function (): void {
    $this->users = new InMemoryUserRepository;
    $this->publisher = new RecordingPublisher;
    $this->delete = new DeleteAccount($this->users, new PassThroughTransactionManager, $this->publisher, FrozenClock::at('2026-12-23 12:00'));
});

it('makes the customer anonymous, soft deletes the account and tells the other modules', function (): void {
    $user = $this->users->add(UserRole::Customer);
    $this->delete->handle($user->id);
    $deleted = $this->users->find($user->id);

    expect($deleted->isDeleted)->toBeTrue()
        ->and($deleted->name)->toBe('Deleted customer')
        ->and($deleted->email)->not->toBe($user->email)
        ->and($this->publisher->events)->toHaveCount(1)
        ->and($this->publisher->events[0])->toBeInstanceOf(AccountDeleted::class)
        ->and($this->publisher->events[0]->userId)->toBe($user->id);
});

it('refuses staff and admins, who are managed by a super admin', function (UserRole $role): void {
    $user = $this->users->add($role);

    expect(fn () => $this->delete->handle($user->id))->toThrow(UserProtected::class)
        ->and($this->users->find($user->id))->toEqual($user)
        ->and($this->publisher->events)->toBe([]);
})->with([UserRole::Staff, UserRole::Admin, UserRole::SuperAdmin]);

it('does not delete an account twice', function (): void {
    $user = $this->users->add(UserRole::Customer, deleted: true);

    expect(fn () => $this->delete->handle($user->id))->toThrow(EntityNotFound::class);
});
