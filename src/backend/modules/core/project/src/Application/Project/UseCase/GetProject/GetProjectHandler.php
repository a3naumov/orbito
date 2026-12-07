<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\GetProject;

use Orbito\Core\Project\Application\Project\Resource\ProjectData;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\Exception\ProjectNotFound;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;

final readonly class GetProjectHandler
{
    public function __construct(
        private ProjectRepository $projects,
    ) {
    }

    /**
     * @throws InvalidStoredProject
     * @throws ProjectNotFound
     */
    public function handle(GetProjectQuery $query): ProjectData
    {
        $project = $this->projects->find(id: $query->id) ?? throw new ProjectNotFound();

        return ProjectData::fromProject(project: $project);
    }
}
