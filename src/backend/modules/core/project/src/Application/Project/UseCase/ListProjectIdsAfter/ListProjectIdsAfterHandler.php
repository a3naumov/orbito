<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\ListProjectIdsAfter;

use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;

final readonly class ListProjectIdsAfterHandler
{
    public function __construct(
        private ProjectRepository $projects,
    ) {
    }

    /**
     * @return list<string> IDs in ascending order after the cursor, including archived projects
     *
     * @throws ProjectReadFailed
     */
    public function handle(ListProjectIdsAfterQuery $query): array
    {
        return $this->projects->idsAfter(cursor: $query->cursor, limit: $query->limit);
    }
}
