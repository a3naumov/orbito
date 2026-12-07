<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\ListProjects;

use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\Exception\ProjectAuthenticationRequired;
use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;

final readonly class ListProjectsHandler
{
    public function __construct(
        private ProjectRepository $projects,
        private UserState $userState,
    ) {
    }

    /**
     * @return Page<Project>
     *
     * @throws InvalidStoredProject
     * @throws ProjectAuthenticationRequired
     * @throws ProjectReadFailed
     * @throws ProjectUserLookupFailed
     */
    public function handle(ListProjectsQuery $query): Page
    {
        $userId = $this->userState->userId() ?? throw new ProjectAuthenticationRequired(message: 'Authentication is required.');

        return $this->projects->paginateForUser(
            userId: $userId,
            parameters: $query->pagination,
            sorting: $query->sorting,
        );
    }
}
