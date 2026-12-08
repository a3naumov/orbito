<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\ListProjects;

use Orbito\Core\Project\Application\Project\Data\Mapper\ProjectDataMapper;
use Orbito\Core\Project\Application\Project\Data\Model\ProjectData;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\Exception\ProjectAuthenticationRequired;
use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;

final readonly class ListProjectsHandler
{
    public function __construct(
        private ProjectRepository $projects,
        private UserState $userState,
        private ProjectDataMapper $mapper,
    ) {
    }

    /**
     * @return Page<ProjectData>
     *
     * @throws InvalidStoredProject
     * @throws ProjectAuthenticationRequired
     * @throws ProjectReadFailed
     * @throws ProjectUserLookupFailed
     */
    public function handle(ListProjectsQuery $query): Page
    {
        $userId = $this->userState->userId() ?? throw new ProjectAuthenticationRequired(message: 'Authentication is required.');

        $page = $this->projects->paginateForUser(
            userId: $userId,
            parameters: $query->pagination,
            sorting: $query->sorting,
        );

        try {
            return new Page(
                items: array_map($this->mapper->fromDomain(...), $page->items),
                parameters: $page->parameters,
                total: $page->total,
            );
        } catch (\InvalidArgumentException $exception) {
            throw new ProjectReadFailed(message: 'Could not paginate projects.', previous: $exception);
        }
    }
}
