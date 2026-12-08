<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\GetOwnedProject;

use Orbito\Core\Project\Application\Project\Data\Mapper\ProjectDataMapper;
use Orbito\Core\Project\Application\Project\Data\Model\ProjectData;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\Exception\ProjectAuthenticationRequired;
use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\Exception\ProjectNotFound;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;

final readonly class GetOwnedProjectHandler
{
    public function __construct(
        private ProjectRepository $projects,
        private UserState $userState,
        private ProjectDataMapper $mapper,
    ) {
    }

    /**
     * @throws ProjectAuthenticationRequired
     * @throws ProjectUserLookupFailed
     * @throws InvalidStoredProject
     * @throws ProjectNotFound
     */
    public function handle(GetOwnedProjectQuery $query): ProjectData
    {
        $userId = $this->userState->userId() ?? throw new ProjectAuthenticationRequired(message: 'Authentication is required.');

        $project = $this->projects->findForUser(id: $query->id, userId: $userId) ?? throw new ProjectNotFound();

        return $this->mapper->fromDomain(project: $project);
    }
}
