<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\Contract;

use Orbito\Shared\Search\Application\Search\SearchResourceCollection;
use Orbito\Shared\Search\Domain\Search\Exception\SearchAuthenticationRequired;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchCriteria;

/**
 * @template-covariant TResult of SearchResource
 */
interface SearchResourceProvider
{
    /**
     * @throws SearchAuthenticationRequired
     * @throws SearchFailed
     */
    public function criteria(string $text): SearchCriteria;

    /**
     * Load current results with the same access restrictions used to search the index.
     *
     * @param list<string> $ids
     *
     * @return SearchResourceCollection<TResult>
     *
     * @throws SearchFailed
     */
    public function results(array $ids, SearchCriteria $criteria): SearchResourceCollection;
}
