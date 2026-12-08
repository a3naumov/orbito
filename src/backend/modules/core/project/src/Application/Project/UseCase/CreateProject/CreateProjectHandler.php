<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\CreateProject;

use Orbito\Core\Project\Application\Project\Data\Mapper\ProjectDataMapper;
use Orbito\Core\Project\Application\Project\Data\Model\ProjectData;
use Orbito\Core\Project\Application\Project\Exception\ProjectIdGenerationFailed;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\Exception\ProjectAuthenticationRequired;
use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectDescription;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectKey;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectName;
use Orbito\Core\Project\Domain\Project\Exception\ProjectKeyAlreadyInUse;
use Orbito\Core\Project\Domain\Project\Exception\ProjectWriteFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectDescription;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectKey;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectName;
use Orbito\Shared\Identity\Application\Identifier\Contract\UuidGenerator;
use Orbito\Shared\Identity\Application\Identifier\Exception\UuidGenerationFailed;

final readonly class CreateProjectHandler
{
    public function __construct(
        private ProjectRepository $projects,
        private UuidGenerator $uuidGenerator,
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
     * @throws ProjectAuthenticationRequired
     * @throws ProjectIdGenerationFailed
     * @throws ProjectUserLookupFailed
     */
    public function handle(CreateProjectCommand $command): ProjectData
    {
        $userId = $this->userState->userId() ?? throw new ProjectAuthenticationRequired(message: 'Authentication is required.');
        $name = ProjectName::fromString(value: $command->name);
        $key = ProjectKey::fromString(value: $command->key);
        $description = ProjectDescription::fromNullableString(value: $command->description);

        try {
            $id = $this->uuidGenerator->generate();
        } catch (UuidGenerationFailed $exception) {
            throw new ProjectIdGenerationFailed(message: 'Could not generate a project identifier.', previous: $exception);
        }

        $project = new Project(
            id: $id,
            name: $name,
            key: $key,
            description: $description,
            userId: $userId,
        );

        $this->projects->add(project: $project);

        return $this->mapper->fromDomain(project: $project);
    }
}
