<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\SearchResourceNotConfigured;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;

final readonly class OpenSearchResourceCatalog
{
    public function __construct(
        private SearchResourceRegistry $resources,
        private IndexDefinitionReader $definitions,
    ) {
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
            try {
                $definition = $this->definitions->readForResource(resource: $resource);
            } catch (SearchResourceNotConfigured) {
                continue;
            }

            $openSearchResources[] = new OpenSearchResource(resource: $resource, indexDefinition: $definition);
        }

        return $openSearchResources;
    }
}
