<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\UseCase\PerformSearch;

use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\Exception\SearchException;
use Orbito\Shared\Search\Application\Search\Exception\SearchResourceNotFound;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchResult;

final readonly class PerformSearchHandler
{
    public function __construct(
        private SearchResourceRegistry $resources,
        private SearchEngine $engine,
    ) {
    }

    /**
     * @throws SearchException
     */
    public function handle(PerformSearchQuery $query): SearchResult
    {
        $searchQuery = $query->searchQuery;
        $resource = $this->resources->find(type: $searchQuery->resource)
            ?? throw new SearchResourceNotFound(message: 'Search resource is not registered: '.$searchQuery->resource.'.');

        return $this->engine->search(resource: $resource, query: $searchQuery);
    }
}
