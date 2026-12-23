<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\Events\AccountDeleted;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Exceptions\UserProtected;
use App\Modules\Identity\Domain\Repositories\UserRepository;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Application\Ports\EventPublisher;
use App\Modules\Shared\Application\Ports\TransactionManager;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;

/**
 * A customer deletes the own account. Name, email and phone are overwritten, then the row is soft
 * deleted, because the orders point at it. Accounts of staff are managed by a super admin.
 */
final class DeleteAccount
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly TransactionManager $transactions,
        private readonly EventPublisher $events,
        private readonly Clock $clock,
    ) {}

    public function handle(int $userId): void
    {
        $this->transactions->run(function () use ($userId): void {
            $user = $this->users->find($userId);

            if ($user === null || $user->isDeleted) {
                throw EntityNotFound::withId('User', $userId);
            }

            if ($user->role !== UserRole::Customer) {
                throw UserProtected::cannotTargetYourself('delete');
            }

            $this->users->anonymize($userId);
            $this->users->delete($userId);
            // The publisher waits for the commit.
            $this->events->publish(new AccountDeleted($userId, $this->clock->now()));
        });
    }
}
