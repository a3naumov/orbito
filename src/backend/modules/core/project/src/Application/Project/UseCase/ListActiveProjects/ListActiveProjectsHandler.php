<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\ListActiveProjects;

use Orbito\Core\Project\Application\Project\Data\Mapper\ProjectDataMapper;
use Orbito\Core\Project\Application\Project\Data\Model\ProjectData;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;

final readonly class ListActiveProjectsHandler
{
    public function __construct(
        private ProjectRepository $projects,
        private ProjectDataMapper $mapper,
    ) {
    }

    /**
     * @return iterable<ProjectData>
     *
     * @throws InvalidStoredProject
     * @throws ProjectReadFailed
     */
    public function handle(ListActiveProjectsQuery $query): iterable
    {
        foreach ($this->projects->iterateActive(batchSize: $query->batchSize) as $project) {
            yield $this->mapper->fromDomain(project: $project);
        }
    }
}
