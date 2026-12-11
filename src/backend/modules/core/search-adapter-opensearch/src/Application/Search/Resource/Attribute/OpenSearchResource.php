<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSource;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\ResourceQueryBuilder;

#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class OpenSearchResource
{
    /**
     * @param class-string                       $indexDefinition
     * @param class-string<ResourceQueryBuilder> $queryBuilder
     * @param class-string<IndexDocumentSource<*>> $documentSource
     */
    public function __construct(
        public string $indexDefinition,
        public string $queryBuilder,
        public string $documentSource,
    ) {
    }
}
