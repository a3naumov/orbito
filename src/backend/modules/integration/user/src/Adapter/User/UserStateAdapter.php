<?php

declare(strict_types=1);

namespace Orbito\Integration\User\Adapter\User;

use Orbito\Core\User\Application\User\Contract\UserState;
use Orbito\Core\User\Application\User\Exception\CurrentUserIdentityLookupFailed;
use Orbito\Integration\User\Port\Auth\AuthenticatedUser;
use Orbito\Integration\User\Port\Auth\Exception\AuthenticatedUserLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class UserStateAdapter implements UserState
{
    public function __construct(
        private ?AuthenticatedUser $authenticatedUser = null,
    ) {
    }

    public function userId(): ?Uuid
    {
        try {
            return $this->authenticatedUser?->userId();
        } catch (AuthenticatedUserLookupFailed $exception) {
            throw new CurrentUserIdentityLookupFailed(message: 'Could not resolve the authenticated user identity.', previous: $exception);
        }
    }
}
