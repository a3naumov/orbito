<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\ListProjects;

use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;

final readonly class ListProjectsHandler
{
    public function __construct(
        private ProjectRepository $projects,
    ) {
    }

    /**
     * @return list<Project>
     */
    public function handle(ListProjectsQuery $query): array
    {
        return $this->projects->all();
    }
}
