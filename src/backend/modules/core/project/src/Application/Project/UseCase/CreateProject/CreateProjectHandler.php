<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\CreateProject;

use Orbito\Core\Project\Application\Project\Exception\ProjectIdGenerationFailed;
use Orbito\Core\Project\Application\User\Contract\ProjectUserValidator;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectName;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectUser;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectName;
use Orbito\Shared\Identity\Application\Identifier\Contract\UuidGenerator;
use Orbito\Shared\Identity\Application\Identifier\Exception\UuidGenerationFailed;

final readonly class CreateProjectHandler
{
    public function __construct(
        private ProjectRepository $projects,
        private UuidGenerator $uuidGenerator,
        private UserState $userState,
        private ProjectUserValidator $userValidator,
    ) {
    }

    /**
     * @throws InvalidProjectName
     * @throws InvalidProjectUser
     * @throws ProjectIdGenerationFailed
     * @throws ProjectUserLookupFailed
     */
    public function handle(CreateProjectCommand $command): Project
    {
        $name = ProjectName::fromString(value: $command->name);
        $userId = $this->userState->userId() ?? throw new InvalidProjectUser(message: 'A user identifier is required.');

        $this->userValidator->validate(userId: $userId);

        try {
            $id = $this->uuidGenerator->generate();
        } catch (UuidGenerationFailed $exception) {
            throw new ProjectIdGenerationFailed(message: 'Could not generate a project identifier.', previous: $exception);
        }

        $project = new Project(
            id: $id,
            name: $name,
            userId: $userId,
        );

        $this->projects->add(project: $project);

        return $project;
    }
}
