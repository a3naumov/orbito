<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSource;

#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class OpenSearchResource
{
    /**
     * @param class-string $indexDefinition
     * @param class-string<IndexDocumentSource<*>>|null $documentSource
     */
    public function __construct(
        public string $indexDefinition,
        public ?string $documentSource = null,
    ) {
    }
}
