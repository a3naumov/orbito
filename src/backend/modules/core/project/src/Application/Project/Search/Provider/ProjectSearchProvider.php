<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Search\Provider;

use Orbito\Core\Project\Application\Project\Search\Resource\ProjectSearchResource;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Shared\Identity\Domain\Identifier\Exception\InvalidUuid;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceProvider;
use Orbito\Shared\Search\Application\Search\SearchResourceCollection;
use Orbito\Shared\Search\Domain\Search\Exception\SearchAuthenticationRequired;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\MatchMode;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchCriteria;
use Orbito\Shared\Search\Domain\Search\ValueObject\TextMatch;

/**
 * @implements SearchResourceProvider<ProjectSearchResource>
 */
final readonly class ProjectSearchProvider implements SearchResourceProvider
{
    public function __construct(
        private ProjectRepository $projects,
        private UserState $userState,
    ) {
    }

    public function criteria(string $text): SearchCriteria
    {
        try {
            $userId = $this->userState->userId() ?? throw new SearchAuthenticationRequired(message: 'Authentication is required.');
        } catch (ProjectUserLookupFailed $exception) {
            throw new SearchFailed(message: 'Could not resolve the project search user.', previous: $exception);
        }

        $key = strtoupper($text);

        return new SearchCriteria(
            matches: [
                new TextMatch(field: 'name', text: $text, mode: MatchMode::LastWordPrefix, boost: 3.0),
                new TextMatch(field: 'description', text: $text, mode: MatchMode::Words),
                new TextMatch(field: 'key', text: $key, mode: MatchMode::Exact, boost: 10.0),
                new TextMatch(field: 'key', text: $key, mode: MatchMode::Prefix, boost: 2.0),
            ],
            filters: ['user_id' => $userId->toString()],
        );
    }

    /**
     * @param list<string> $ids
     *
     * @return SearchResourceCollection<ProjectSearchResource>
     *
     * @throws SearchFailed
     */
    public function results(array $ids, SearchCriteria $criteria): SearchResourceCollection
    {
        $userId = $criteria->filters['user_id'] ?? null;

        if (!is_string($userId)) {
            throw new SearchFailed(message: 'Project search requires an owner filter.');
        }

        try {
            $projects = $this->projects->findByIdsForUser(
                ids: array_map(Uuid::fromString(...), $ids),
                userId: Uuid::fromString(value: $userId),
            );

            return new SearchResourceCollection(resources: array_map(ProjectSearchResource::fromProject(...), $projects));
        } catch (InvalidUuid|ProjectReadFailed $exception) {
            throw new SearchFailed(message: 'Could not load project search results.', previous: $exception);
        }
    }
}
