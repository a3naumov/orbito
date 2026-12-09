<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\Contract;

use Orbito\Shared\Search\Application\Search\Exception\SearchException;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchResult;

interface SearchEngine
{
    /**
     * @throws SearchException
     */
    public function search(SearchResource $resource, SearchQuery $query): SearchResult;
}
