<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Engine;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\SearchClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Mapper\SearchResultMapper;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchResult;

final readonly class OpensearchSearchEngine implements SearchEngine
{
    public function __construct(
        private IndexDefinitionReader $indexDefinitions,
        private RequestBuilder $requestBuilder,
        private SearchClient $client,
        private SearchResultMapper $mapper,
    ) {
    }

    /**
     * @throws SearchFailed
     */
    public function search(SearchResource $resource, SearchQuery $query): SearchResult
    {
        try {
            $definition = $this->indexDefinitions->readForResource(resource: $resource);
            $request = $this->requestBuilder->build(resource: $resource, definition: $definition, query: $query);
            $response = $this->client->search(request: $request);

            return $this->mapper->map(response: $response);
        } catch (\Throwable $exception) {
            throw new SearchFailed(message: 'Could not execute the OpenSearch query.', previous: $exception);
        }
    }
}
