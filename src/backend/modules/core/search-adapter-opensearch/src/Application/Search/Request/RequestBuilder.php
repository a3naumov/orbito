<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\ResourceQueryBuilderResolver;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Sort\SortBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Body;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Pagination\PageWindow;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;

final readonly class RequestBuilder
{
    public function __construct(
        private ResourceQueryBuilderResolver $queries,
        private SortBuilder $sorts,
    ) {
    }

    /**
     * @throws OperationFailed
     */
    public function build(SearchResource $resource, IndexDefinition $definition, SearchQuery $query): Request
    {
        $queryBuilder = $this->queries->resolve(resource: $resource);

        return new Request(
            index: $definition->index,
            body: new Body(
                pagination: new PageWindow(
                    from: ($query->pagination->page - 1) * $query->pagination->perPage,
                    size: $query->pagination->perPage,
                ),
                query: $queryBuilder->build(definition: $definition, query: $query),
                sort: $this->sorts->build(definition: $definition, query: $query),
            ),
        );
    }
}
