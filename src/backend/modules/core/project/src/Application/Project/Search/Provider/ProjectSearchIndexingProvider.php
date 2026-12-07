<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Search\Provider;

use Orbito\Core\Project\Application\Project\Search\Resource\ProjectSearchResource;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Shared\Identity\Domain\Identifier\Exception\InvalidUuid;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexingProvider;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

/**
 * @implements SearchIndexingProvider<ProjectSearchResource>
 */
final readonly class ProjectSearchIndexingProvider implements SearchIndexingProvider
{
    public function __construct(
        private ProjectRepository $projects,
    ) {
    }

    public function resource(string $id): ?ProjectSearchResource
    {
        try {
            $project = $this->projects->find(id: Uuid::fromString(value: $id));

            return null === $project ? null : ProjectSearchResource::fromProject(project: $project);
        } catch (InvalidUuid|InvalidStoredProject $exception) {
            throw new SearchFailed(message: 'Could not load a project document for indexing.', previous: $exception);
        }
    }

    public function idsAfter(?string $cursor, int $limit): array
    {
        try {
            return $this->projects->idsAfter(cursor: $cursor, limit: $limit);
        } catch (ProjectReadFailed $exception) {
            throw new SearchFailed(message: 'Could not read project identifiers for indexing.', previous: $exception);
        }
    }
}
