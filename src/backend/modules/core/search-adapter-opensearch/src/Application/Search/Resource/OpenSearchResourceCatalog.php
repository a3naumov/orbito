<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\SearchResourceNotConfigured;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;

final readonly class OpenSearchResourceCatalog
{
    public function __construct(
        private SearchResourceRegistry $resources,
        private IndexDefinitionReader $definitions,
    ) {
    }

    /**
     * @throws InvalidIndexDefinition
     */
    public function find(string $type): ?OpenSearchResource
    {
        $resource = $this->resources->find(type: $type);

        return null === $resource ? null : $this->describe(resource: $resource);
    }

    /**
     * @return list<OpenSearchResource>
     *
     * @throws InvalidIndexDefinition
     */
    public function all(): array
    {
        $openSearchResources = [];

        foreach ($this->resources->all() as $resource) {
            $description = $this->describe(resource: $resource);

            if (null !== $description) {
                $openSearchResources[] = $description;
            }
        }

        return $openSearchResources;
    }

    /**
     * @throws InvalidIndexDefinition
     */
    private function describe(SearchResource $resource): ?OpenSearchResource
    {
        try {
            $definition = $this->definitions->readForResource(resource: $resource);
        } catch (SearchResourceNotConfigured) {
            return null;
        }

        return new OpenSearchResource(resource: $resource, indexDefinition: $definition);
    }
}
