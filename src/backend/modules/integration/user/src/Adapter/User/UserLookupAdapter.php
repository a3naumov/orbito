<?php

declare(strict_types=1);

namespace Orbito\Integration\User\Adapter\User;

use Orbito\Core\User\Application\User\UseCase\GetUser\GetUserHandler;
use Orbito\Core\User\Application\User\UseCase\GetUser\GetUserQuery;
use Orbito\Core\User\Domain\User\Exception\UserNotFound;
use Orbito\Integration\User\Port\User\Exception\UserLookupFailed;
use Orbito\Integration\User\Port\User\UserLookup;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class UserLookupAdapter implements UserLookup
{
    public function __construct(
        private GetUserHandler $getUser,
    ) {
    }

    public function exists(Uuid $id): bool
    {
        try {
            $this->getUser->handle(query: new GetUserQuery(id: $id));

            return true;
        } catch (UserNotFound) {
            return false;
        } catch (\Throwable $exception) {
            throw new UserLookupFailed(message: 'Could not look up the user.', previous: $exception);
        }
    }
}
