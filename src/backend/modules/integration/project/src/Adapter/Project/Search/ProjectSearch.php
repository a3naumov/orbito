<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\Project\Search;

use Illuminate\Config\Repository;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\OpenSearchResourceDefinition;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\TextField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\MatchMode;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchCriteria;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchIndex;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchSortField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\TextMatch;
use Orbito\Core\Project\Application\Project\Resource\ProjectData;
use Orbito\Core\Project\Application\Project\UseCase\GetOwnedProjectsByIds\GetOwnedProjectsByIdsHandler;
use Orbito\Core\Project\Application\Project\UseCase\GetOwnedProjectsByIds\GetOwnedProjectsByIdsQuery;
use Orbito\Core\Project\Application\Project\UseCase\GetProject\GetProjectHandler;
use Orbito\Core\Project\Application\Project\UseCase\GetProject\GetProjectQuery;
use Orbito\Core\Project\Application\Project\UseCase\ListProjectIdsAfter\ListProjectIdsAfterHandler;
use Orbito\Core\Project\Application\Project\UseCase\ListProjectIdsAfter\ListProjectIdsAfterQuery;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\Exception\ProjectNotFound;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectSortField;
use Orbito\Shared\Identity\Domain\Identifier\Exception\InvalidUuid;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use Orbito\Shared\Search\Domain\Search\Exception\SearchAuthenticationRequired;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

final readonly class ProjectSearch
{
    public const string TYPE = 'projects';

    public function __construct(
        private Repository $config,
        private UserState $userState,
        private GetProjectHandler $project,
        private GetOwnedProjectsByIdsHandler $ownedProjects,
        private ListProjectIdsAfterHandler $projectIds,
    ) {
    }

    public function definition(): OpenSearchResourceDefinition
    {
        return new OpenSearchResourceDefinition(
            index: $this->index(...),
            criteria: $this->criteria(...),
            results: $this->results(...),
            document: $this->document(...),
            idsAfter: $this->idsAfter(...),
        );
    }

    /**
     * @throws SearchFailed
     */
    private function index(): SearchIndex
    {
        try {
            $nameKeyword = new KeywordField(name: 'keyword');
            $name = new TextField(name: 'name', subfields: [$nameKeyword]);
            $key = new KeywordField(name: 'key');

            return new SearchIndex(
                name: $this->config->string('project.search.engines.opensearch.index'),
                fields: [
                    new KeywordField(name: 'user_id'),
                    $name,
                    $key,
                    new TextField(name: 'description'),
                ],
                sortFields: [
                    new SearchSortField(name: ProjectSortField::Name, field: $name, subfield: $nameKeyword),
                    new SearchSortField(name: ProjectSortField::Key, field: $key),
                ],
            );
        } catch (\InvalidArgumentException $exception) {
            throw new SearchFailed(message: 'The project search index is misconfigured.', previous: $exception);
        }
    }

    /**
     * @throws SearchAuthenticationRequired
     * @throws SearchFailed
     */
    private function criteria(string $text): SearchCriteria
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
     * @return array<string, array{id: string, name: string, key: string, description: string|null}>
     *
     * @throws SearchFailed
     */
    private function results(array $ids, SearchCriteria $criteria): array
    {
        $userId = $criteria->filters['user_id'] ?? null;

        if (!is_string($userId)) {
            throw new SearchFailed(message: 'Project search requires an owner filter.');
        }

        try {
            $projects = $this->ownedProjects->handle(query: new GetOwnedProjectsByIdsQuery(
                ids: array_map(Uuid::fromString(...), $ids),
                userId: Uuid::fromString(value: $userId),
            ));

            return array_map(static fn (ProjectData $project): array => $project->publicFields(), $projects);
        } catch (InvalidUuid|ProjectReadFailed $exception) {
            throw new SearchFailed(message: 'Could not load project search results.', previous: $exception);
        }
    }

    /**
     * @return array{user_id: string, name: string, key: string, description: string|null}|null
     *
     * @throws SearchFailed
     */
    private function document(string $id): ?array
    {
        try {
            $project = $this->project->handle(query: new GetProjectQuery(id: Uuid::fromString(value: $id)));

            return [
                'user_id' => $project->userId,
                'name' => $project->name,
                'key' => $project->key,
                'description' => $project->description,
            ];
        } catch (ProjectNotFound) {
            return null;
        } catch (InvalidUuid|InvalidStoredProject $exception) {
            throw new SearchFailed(message: 'Could not load a project document for indexing.', previous: $exception);
        }
    }

    /**
     * @return list<string>
     *
     * @throws SearchFailed
     */
    private function idsAfter(?string $cursor, int $limit): array
    {
        try {
            return $this->projectIds->handle(query: new ListProjectIdsAfterQuery(cursor: $cursor, limit: $limit));
        } catch (ProjectReadFailed $exception) {
            throw new SearchFailed(message: 'Could not read project identifiers for indexing.', previous: $exception);
        }
    }
}
