<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\GetCurrentUser;

use Orbito\Core\User\Application\User\Contract\UserState;
use Orbito\Core\User\Application\User\Exception\InvalidUserIdentifier;
use Orbito\Core\User\Application\User\Exception\UserIdentificationRequired;
use Orbito\Core\User\Domain\User\Entity\User;
use Orbito\Core\User\Domain\User\Exception\InvalidStoredUser;
use Orbito\Core\User\Domain\User\Exception\UserNotFound;
use Orbito\Core\User\Domain\User\Repository\UserRepository;

final readonly class GetCurrentUserHandler
{
    public function __construct(
        private UserRepository $users,
        private UserState $userState,
    ) {
    }

    /**
     * @throws InvalidStoredUser
     * @throws InvalidUserIdentifier
     * @throws UserIdentificationRequired
     * @throws UserNotFound
     */
    public function handle(GetCurrentUserQuery $query): User
    {
        $id = $this->userState->userId() ?? throw new UserIdentificationRequired(message: 'A user identifier is required.');

        return $this->users->find(id: $id) ?? throw new UserNotFound(message: 'User not found.');
    }
}
