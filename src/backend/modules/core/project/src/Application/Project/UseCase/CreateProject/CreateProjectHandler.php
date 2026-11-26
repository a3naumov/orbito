<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\CreateProject;

use Orbito\Core\Project\Application\Project\Exception\ProjectIdGenerationFailed;
use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectName;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectName;
use Orbito\Shared\Identity\Application\Identifier\Contract\UuidGenerator;
use Orbito\Shared\Identity\Application\Identifier\Exception\UuidGenerationFailed;

final readonly class CreateProjectHandler
{
    public function __construct(
        private ProjectRepository $projects,
        private UuidGenerator $uuidGenerator,
    ) {
    }

    /**
     * @throws InvalidProjectName
     * @throws ProjectIdGenerationFailed
     */
    public function handle(CreateProjectCommand $command): Project
    {
        try {
            $id = $this->uuidGenerator->generate();
        } catch (UuidGenerationFailed $exception) {
            throw new ProjectIdGenerationFailed(message: 'Could not generate a project identifier.', previous: $exception);
        }

        $project = new Project(
            id: $id,
            name: ProjectName::fromString(value: $command->name),
        );
        $this->projects->add(project: $project);

        return $project;
    }
}
