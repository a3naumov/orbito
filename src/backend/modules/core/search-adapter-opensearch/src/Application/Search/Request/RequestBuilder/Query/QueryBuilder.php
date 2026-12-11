<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query\MatchAllQuery;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query\MultiMatchQuery;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query\QueryClause;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;

final readonly class QueryBuilder implements ResourceQueryBuilder
{
    /**
     * @throws OperationFailed
     */
    public function build(IndexDefinition $definition, SearchQuery $query): QueryClause
    {
        $text = trim($query->query ?? '');

        if ('' !== $text && [] === $definition->searchFields) {
            throw new OperationFailed(message: 'No OpenSearch text fields are configured for resource '.$query->resource.'.');
        }

        if ('' === $text) {
            return new MatchAllQuery();
        }

        return new MultiMatchQuery(
            text: $text,
            fields: $definition->searchFields,
        );
    }
}
