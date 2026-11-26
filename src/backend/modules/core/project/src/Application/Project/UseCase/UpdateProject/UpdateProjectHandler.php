<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\UpdateProject;

use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectName;
use Orbito\Core\Project\Domain\Project\Exception\ProjectNotFound;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectName;

final readonly class UpdateProjectHandler
{
    public function __construct(
        private ProjectRepository $projects,
    ) {
    }

    /**
     * @throws InvalidProjectName
     * @throws ProjectNotFound
     */
    public function handle(UpdateProjectCommand $command): Project
    {
        $project = new Project(
            id: $command->id,
            name: ProjectName::fromString(value: $command->name),
        );

        if (!$this->projects->update(project: $project)) {
            throw new ProjectNotFound();
        }

        return $project;
    }
}
