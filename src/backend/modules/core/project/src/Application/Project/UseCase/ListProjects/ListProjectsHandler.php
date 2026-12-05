<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\ListProjects;

use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;

final readonly class ListProjectsHandler
{
    public function __construct(
        private ProjectRepository $projects,
    ) {
    }

    /**
     * @return Page<Project>
     *
     * @throws InvalidStoredProject
     * @throws ProjectReadFailed
     */
    public function handle(ListProjectsQuery $query): Page
    {
        return $this->projects->paginate(parameters: $query->pagination);
    }
}
