<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Mapper;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\Hits\Hit;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\TotalRelation;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchResult;

final readonly class SearchResultMapper
{
    /**
     * @throws OperationFailed
     * @throws \InvalidArgumentException
     */
    public function map(Response $response): SearchResult
    {
        if ($response->timedOut || $response->terminatedEarly || 0 !== $response->shards->failed) {
            throw new OperationFailed(message: 'OpenSearch did not return a complete search response.');
        }

        $hits = $response->hits;

        if (TotalRelation::Exact !== $hits->total->relation || count($hits->hits) > $hits->total->value) {
            throw new OperationFailed(message: 'OpenSearch did not return valid hits with an exact total.');
        }

        return new SearchResult(
            ids: array_map(static fn (Hit $hit): string => $hit->id, $hits->hits),
            total: $hits->total->value,
        );
    }
}
