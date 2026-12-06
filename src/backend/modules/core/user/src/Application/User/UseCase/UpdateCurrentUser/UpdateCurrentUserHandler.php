<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\UpdateCurrentUser;

use Orbito\Core\User\Application\User\Exception\CurrentUserIdentityLookupFailed;
use Orbito\Core\User\Application\User\Exception\UserIdentificationRequired;
use Orbito\Core\User\Application\User\UseCase\GetCurrentUser\GetCurrentUserHandler;
use Orbito\Core\User\Application\User\UseCase\GetCurrentUser\GetCurrentUserQuery;
use Orbito\Core\User\Domain\User\Entity\User;
use Orbito\Core\User\Domain\User\Exception\InvalidStoredUser;
use Orbito\Core\User\Domain\User\Exception\UserNotFound;
use Orbito\Core\User\Domain\User\Repository\UserRepository;

final readonly class UpdateCurrentUserHandler
{
    public function __construct(
        private GetCurrentUserHandler $getCurrentUser,
        private UserRepository $users,
    ) {
    }

    /**
     * @throws InvalidStoredUser
     * @throws CurrentUserIdentityLookupFailed
     * @throws UserIdentificationRequired
     * @throws UserNotFound
     */
    public function handle(UpdateCurrentUserCommand $command): User
    {
        $user = $this->getCurrentUser->handle(query: new GetCurrentUserQuery());
        $updated = new User(
            id: $user->id,
            email: $user->email,
            firstName: $command->firstName,
            lastName: $command->lastName,
        );

        if (!$this->users->updateNames(user: $updated)) {
            throw new UserNotFound();
        }

        return $updated;
    }
}
