<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Laravel\Index;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSource;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSourceResolver;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute\OpenSearchResourceAttributeReader;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Psr\Container\ContainerInterface;

final readonly class LaravelIndexDocumentSourceResolver implements IndexDocumentSourceResolver
{
    public function __construct(
        private OpenSearchResourceAttributeReader $attributes,
        private ContainerInterface $container,
    ) {
    }

    /**
     * @return IndexDocumentSource<object>|null
     *
     * @throws OperationFailed
     */
    public function resolve(OpenSearchResource $resource): ?IndexDocumentSource
    {
        $type = $resource->resource->type();

        try {
            $sourceClass = $this->attributes->read(resource: $resource->resource)->documentSource;

            if (null === $sourceClass) {
                return null;
            }

            $source = $this->container->get($sourceClass);
        } catch (\Throwable $exception) {
            throw new OperationFailed(message: 'Could not resolve the OpenSearch document source for resource '.$type.'.', previous: $exception);
        }

        if (!$source instanceof IndexDocumentSource) {
            throw new OperationFailed(message: 'OpenSearch document source for resource '.$type.' must implement IndexDocumentSource.');
        }

        return $source;
    }
}
