<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\DeleteProject;

use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\Exception\ProjectAuthenticationRequired;
use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Core\Project\Domain\Project\Exception\ProjectKeyAlreadyInUse;
use Orbito\Core\Project\Domain\Project\Exception\ProjectWriteFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;

final readonly class DeleteProjectHandler
{
    public function __construct(
        private ProjectRepository $projects,
        private UserState $userState,
    ) {
    }

    /**
     * @throws ProjectAuthenticationRequired
     * @throws ProjectKeyAlreadyInUse
     * @throws ProjectUserLookupFailed
     * @throws ProjectWriteFailed
     */
    public function handle(DeleteProjectCommand $command): void
    {
        $userId = $this->userState->userId() ?? throw new ProjectAuthenticationRequired(message: 'Authentication is required.');
        $this->projects->deleteForUser(id: $command->id, userId: $userId);
    }
}
