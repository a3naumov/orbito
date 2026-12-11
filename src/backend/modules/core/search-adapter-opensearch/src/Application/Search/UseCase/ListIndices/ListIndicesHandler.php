<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\UseCase\ListIndices;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Data\Model\IndexSummary;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Status\IndexStatusResolver;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResourceCatalog;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;

final readonly class ListIndicesHandler
{
    public function __construct(
        private OpenSearchResourceCatalog $resources,
        private IndexStatusResolver $statuses,
    ) {
    }

    /**
     * @return list<IndexSummary>
     *
     * @throws OperationFailed
     * @throws InvalidIndexDefinition
     */
    public function handle(ListIndicesQuery $query): array
    {
        $indices = [];

        foreach ($this->resources->all() as $resource) {
            $indices[] = new IndexSummary(
                resource: $resource->resource->type(),
                name: $resource->indexDefinition->index,
                status: $this->statuses->resolve(resource: $resource),
            );
        }

        usort($indices, static fn (IndexSummary $left, IndexSummary $right): int => strcmp($left->name, $right->name));

        return $indices;
    }
}
