<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\UseCase\ReindexIndices;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSourceResolver;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Reindex\IndexReindexer;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResourceCatalog;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;

final readonly class ReindexIndicesHandler
{
    public function __construct(
        private OpenSearchResourceCatalog $resources,
        private IndexDocumentSourceResolver $sources,
        private IndexReindexer $reindexer,
    ) {
    }

    /**
     * @throws InvalidIndexDefinition
     * @throws OperationFailed
     */
    public function handle(ReindexIndicesCommand $command): void
    {
        $all = [] === $command->resources;
        $resources = $all ? $this->resources->all() : $this->selectResources(types: $command->resources);
        $targets = [];

        foreach ($resources as $resource) {
            $source = $this->sources->resolve(resource: $resource);

            if (null !== $source) {
                $targets[] = [$resource, $source];
            } elseif (!$all) {
                throw new OperationFailed(message: 'No OpenSearch document source is configured for resource '.$resource->resource->type().'.');
            }
        }

        foreach ($targets as [$resource, $source]) {
            $this->reindexer->reindex(resource: $resource, source: $source);
        }
    }

    /**
     * @param list<string> $types
     *
     * @return list<OpenSearchResource>
     *
     * @throws InvalidIndexDefinition
     * @throws OperationFailed
     */
    private function selectResources(array $types): array
    {
        $resources = [];

        foreach (array_unique($types) as $type) {
            if ('' === trim($type)) {
                throw new OperationFailed(message: 'Resource types must not be empty.');
            }

            $resources[] = $this->resources->find(type: $type)
                ?? throw new OperationFailed(message: 'Unknown OpenSearch resource '.$type.'.');
        }

        return $resources;
    }
}
