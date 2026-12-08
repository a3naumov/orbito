<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\GetCurrentUser;

use Orbito\Core\User\Application\User\Contract\UserState;
use Orbito\Core\User\Application\User\Data\Model\UserData;
use Orbito\Core\User\Application\User\Exception\CurrentUserIdentityLookupFailed;
use Orbito\Core\User\Application\User\Exception\UserIdentificationRequired;
use Orbito\Core\User\Application\User\UseCase\GetUser\GetUserHandler;
use Orbito\Core\User\Application\User\UseCase\GetUser\GetUserQuery;
use Orbito\Core\User\Domain\User\Exception\InvalidStoredUser;
use Orbito\Core\User\Domain\User\Exception\UserNotFound;

final readonly class GetCurrentUserHandler
{
    public function __construct(
        private GetUserHandler $getUser,
        private UserState $userState,
    ) {
    }

    /**
     * @throws InvalidStoredUser
     * @throws CurrentUserIdentityLookupFailed
     * @throws UserIdentificationRequired
     * @throws UserNotFound
     */
    public function handle(GetCurrentUserQuery $query): UserData
    {
        $id = $this->userState->userId() ?? throw new UserIdentificationRequired(message: 'A user identifier is required.');

        return $this->getUser->handle(query: new GetUserQuery(id: $id));
    }
}
