<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\Project;

use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Integration\Project\Port\User\CurrentUser;
use Orbito\Integration\Project\Port\User\Exception\CurrentUserLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class ProjectUserStateAdapter implements UserState
{
    public function __construct(
        private ?CurrentUser $currentUser = null,
    ) {
    }

    public function userId(): ?Uuid
    {
        try {
            return $this->currentUser?->userId();
        } catch (CurrentUserLookupFailed $exception) {
            throw new ProjectUserLookupFailed(message: 'Could not resolve the authenticated project user.', previous: $exception);
        }
    }
}
