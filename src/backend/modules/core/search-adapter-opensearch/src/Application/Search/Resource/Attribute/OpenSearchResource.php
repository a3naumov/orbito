<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute;

#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class OpenSearchResource
{
    /**
     * @param class-string $indexDefinition
     */
    public function __construct(
        public string $indexDefinition,
    ) {
    }
}
