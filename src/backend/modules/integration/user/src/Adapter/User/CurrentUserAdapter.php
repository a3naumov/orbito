<?php

declare(strict_types=1);

namespace Orbito\Integration\User\Adapter\User;

use Orbito\Core\User\Application\User\Exception\UserIdentificationRequired;
use Orbito\Core\User\Application\User\UseCase\GetCurrentUser\GetCurrentUserHandler;
use Orbito\Core\User\Application\User\UseCase\GetCurrentUser\GetCurrentUserQuery;
use Orbito\Core\User\Domain\User\Exception\UserNotFound;
use Orbito\Integration\User\Port\User\CurrentUser;
use Orbito\Integration\User\Port\User\Exception\CurrentUserLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class CurrentUserAdapter implements CurrentUser
{
    public function __construct(
        private GetCurrentUserHandler $getCurrentUser,
    ) {
    }

    public function userId(): ?Uuid
    {
        try {
            $user = $this->getCurrentUser->handle(query: new GetCurrentUserQuery());

            return Uuid::fromString(value: $user->id);
        } catch (UserIdentificationRequired|UserNotFound) {
            return null;
        } catch (\Throwable $exception) {
            throw new CurrentUserLookupFailed(message: 'Could not look up the current user.', previous: $exception);
        }
    }
}
