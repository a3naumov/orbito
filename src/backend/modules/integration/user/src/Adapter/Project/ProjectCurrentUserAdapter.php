<?php

declare(strict_types=1);

namespace Orbito\Integration\User\Adapter\Project;

use Orbito\Integration\Project\Port\User\CurrentUser as ProjectCurrentUser;
use Orbito\Integration\Project\Port\User\Exception\CurrentUserLookupFailed as ProjectCurrentUserLookupFailed;
use Orbito\Integration\User\Port\User\CurrentUser;
use Orbito\Integration\User\Port\User\Exception\CurrentUserLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class ProjectCurrentUserAdapter implements ProjectCurrentUser
{
    public function __construct(
        private CurrentUser $currentUser,
    ) {
    }

    /**
     * @throws ProjectCurrentUserLookupFailed
     */
    public function userId(): ?Uuid
    {
        try {
            return $this->currentUser->userId();
        } catch (CurrentUserLookupFailed $exception) {
            throw new ProjectCurrentUserLookupFailed(message: 'Could not look up the current user for projects.', previous: $exception);
        }
    }
}
