<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\UpdateProject;

use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectName;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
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
     * @throws InvalidStoredProject
     * @throws ProjectNotFound
     */
    public function handle(UpdateProjectCommand $command): Project
    {
        $name = ProjectName::fromString(value: $command->name);
        $project = $this->projects->find(id: $command->id) ?? throw new ProjectNotFound();

        $updatedProject = new Project(
            id: $project->id,
            name: $name,
            userId: $project->userId,
        );

        if (!$this->projects->update(project: $updatedProject)) {
            throw new ProjectNotFound();
        }

        return $updatedProject;
    }
}
