<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Engine;

use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchResult;

final readonly class OpensearchSearchEngine implements SearchEngine
{
    /**
     * @throws SearchFailed
     */
    public function search(SearchResource $resource, SearchQuery $query): SearchResult
    {
        throw new SearchFailed(message: 'Could not execute the OpenSearch query.');
    }
}
