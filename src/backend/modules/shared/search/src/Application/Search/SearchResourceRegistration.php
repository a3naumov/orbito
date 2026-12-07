<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search;

use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexingProvider;
use Orbito\Shared\Search\Application\Search\Contract\SearchIndexDefinition;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceDataMapper;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceProvider;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchIndex;

final readonly class SearchResourceRegistration
{
    /**
     * @param \Closure(): SearchIndexDefinition                  $index
     * @param \Closure(): SearchResourceProvider<SearchResource> $search
     * @param \Closure(): SearchIndexingProvider<SearchResource> $indexing
     * @param \Closure(): SearchResourceDataMapper               $dataMapper
     */
    public function __construct(
        private \Closure $index,
        private \Closure $search,
        private \Closure $indexing,
        private \Closure $dataMapper,
    ) {
    }

    /**
     * @throws SearchFailed
     */
    public function index(): SearchIndex
    {
        return ($this->index)()->index();
    }

    /**
     * @return SearchResourceProvider<SearchResource>
     */
    public function search(): SearchResourceProvider
    {
        return ($this->search)();
    }

    /**
     * @return SearchIndexingProvider<SearchResource>
     */
    public function indexing(): SearchIndexingProvider
    {
        return ($this->indexing)();
    }

    public function dataMapper(): SearchResourceDataMapper
    {
        return ($this->dataMapper)();
    }
}
