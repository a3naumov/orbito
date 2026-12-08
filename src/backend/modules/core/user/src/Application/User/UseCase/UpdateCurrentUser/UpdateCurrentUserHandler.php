<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\UpdateCurrentUser;

use Orbito\Core\User\Application\User\Contract\UserState;
use Orbito\Core\User\Application\User\Data\Mapper\UserDataMapper;
use Orbito\Core\User\Application\User\Data\Model\UserData;
use Orbito\Core\User\Application\User\Exception\CurrentUserIdentityLookupFailed;
use Orbito\Core\User\Application\User\Exception\UserIdentificationRequired;
use Orbito\Core\User\Domain\User\Entity\User;
use Orbito\Core\User\Domain\User\Exception\InvalidStoredUser;
use Orbito\Core\User\Domain\User\Exception\UserNotFound;
use Orbito\Core\User\Domain\User\Repository\UserRepository;

final readonly class UpdateCurrentUserHandler
{
    public function __construct(
        private UserState $userState,
        private UserRepository $users,
        private UserDataMapper $mapper,
    ) {
    }

    /**
     * @throws InvalidStoredUser
     * @throws CurrentUserIdentityLookupFailed
     * @throws UserIdentificationRequired
     * @throws UserNotFound
     */
    public function handle(UpdateCurrentUserCommand $command): UserData
    {
        $id = $this->userState->userId() ?? throw new UserIdentificationRequired(message: 'A user identifier is required.');
        $user = $this->users->find(id: $id) ?? throw new UserNotFound(message: 'User not found.');

        $updated = new User(
            id: $user->id,
            email: $user->email,
            firstName: $command->firstName,
            lastName: $command->lastName,
        );

        if (!$this->users->updateNames(user: $updated)) {
            throw new UserNotFound();
        }

        return $this->mapper->fromDomain(user: $updated);
    }
}
