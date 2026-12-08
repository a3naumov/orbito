<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\GetOwnedProjectsByIds;

use Orbito\Core\Project\Application\Project\Resource\ProjectData;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;

final readonly class GetOwnedProjectsByIdsHandler
{
    public function __construct(
        private ProjectRepository $projects,
    ) {
    }

    /**
     * @return array<string, ProjectData> Projects keyed by ID
     *
     * @throws ProjectReadFailed
     */
    public function handle(GetOwnedProjectsByIdsQuery $query): array
    {
        return array_map(ProjectData::fromProject(...), $this->projects->findByIdsForUser(ids: $query->ids, userId: $query->userId));
    }
}
