<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\UpdateProject;

use Orbito\Core\Project\Application\Project\Data\Mapper\ProjectDataMapper;
use Orbito\Core\Project\Application\Project\Data\Model\ProjectData;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\Exception\ProjectAuthenticationRequired;
use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectDescription;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectKey;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectName;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\Exception\ProjectKeyAlreadyInUse;
use Orbito\Core\Project\Domain\Project\Exception\ProjectNotFound;
use Orbito\Core\Project\Domain\Project\Exception\ProjectWriteFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectDescription;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectKey;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectName;

final readonly class UpdateProjectHandler
{
    public function __construct(
        private ProjectRepository $projects,
        private UserState $userState,
        private ProjectDataMapper $mapper,
    ) {
    }

    /**
     * @throws InvalidProjectDescription
     * @throws InvalidProjectKey
     * @throws InvalidProjectName
     * @throws ProjectKeyAlreadyInUse
     * @throws ProjectWriteFailed
     * @throws InvalidStoredProject
     * @throws ProjectNotFound
     * @throws ProjectAuthenticationRequired
     * @throws ProjectUserLookupFailed
     */
    public function handle(UpdateProjectCommand $command): ProjectData
    {
        $userId = $this->userState->userId() ?? throw new ProjectAuthenticationRequired(message: 'Authentication is required.');
        $name = ProjectName::fromString(value: $command->name);
        $key = ProjectKey::fromString(value: $command->key);
        $description = ProjectDescription::fromNullableString(value: $command->description);
        $project = $this->projects->findForUser(id: $command->id, userId: $userId) ?? throw new ProjectNotFound();

        $updatedProject = new Project(
            id: $project->id,
            name: $name,
            key: $key,
            description: $description,
            userId: $project->userId,
        );

        if (!$this->projects->update(project: $updatedProject)) {
            throw new ProjectNotFound();
        }

        return $this->mapper->fromDomain(project: $updatedProject);
    }
}
