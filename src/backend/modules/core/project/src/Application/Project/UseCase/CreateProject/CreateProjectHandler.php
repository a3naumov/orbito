<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\CreateProject;

use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectName;
use Orbito\Shared\Identity\Application\Identifier\Contract\UuidGenerator;

final readonly class CreateProjectHandler
{
    public function __construct(
        private ProjectRepository $projects,
        private UuidGenerator $uuidGenerator,
    ) {
    }

    public function handle(CreateProjectCommand $command): Project
    {
        $project = new Project(
            id: $this->uuidGenerator->generate(),
            name: ProjectName::fromString(value: $command->name),
        );
        $this->projects->add(project: $project);

        return $project;
    }
}
