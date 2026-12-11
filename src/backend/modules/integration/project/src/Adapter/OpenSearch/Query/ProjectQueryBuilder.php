<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\OpenSearch\Query;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\QueryBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\ResourceQueryBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query\BoolQuery;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query\TermQuery;
use Orbito\Integration\Project\Adapter\OpenSearch\Index\ProjectIndex;
use Orbito\Integration\Project\Port\User\CurrentUser;
use Orbito\Integration\Project\Port\User\Exception\CurrentUserLookupFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;

final readonly class ProjectQueryBuilder implements ResourceQueryBuilder
{
    public function __construct(
        private QueryBuilder $queries,
        private CurrentUser $currentUser,
    ) {
    }

    /**
     * @throws OperationFailed
     */
    public function build(IndexDefinition $definition, SearchQuery $query): BoolQuery
    {
        try {
            $userId = $this->currentUser->userId();
        } catch (CurrentUserLookupFailed $exception) {
            throw new OperationFailed(message: 'Could not identify the current user for project search.', previous: $exception);
        }

        if (null === $userId) {
            throw new OperationFailed(message: 'A current user is required for project search.');
        }

        return new BoolQuery(
            must: $this->queries->build(definition: $definition, query: $query),
            filter: [new TermQuery(field: ProjectIndex::USER_ID_FIELD, value: $userId->toString())],
        );
    }
}
