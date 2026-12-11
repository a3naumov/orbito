<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Laravel\Request;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\ResourceQueryBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\ResourceQueryBuilderResolver;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute\OpenSearchResourceAttributeReader;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Psr\Container\ContainerInterface;

final readonly class LaravelResourceQueryBuilderResolver implements ResourceQueryBuilderResolver
{
    public function __construct(
        private OpenSearchResourceAttributeReader $attributes,
        private ContainerInterface $container,
    ) {
    }

    /**
     * @throws OperationFailed
     */
    public function resolve(SearchResource $resource): ResourceQueryBuilder
    {
        try {
            $builderClass = $this->attributes->read(resource: $resource)->queryBuilder;
            $builder = $this->container->get($builderClass);
        } catch (\Throwable $exception) {
            throw new OperationFailed(message: 'Could not resolve the OpenSearch query builder for resource '.$resource->type().'.', previous: $exception);
        }

        if (!$builder instanceof ResourceQueryBuilder) {
            throw new OperationFailed(message: 'OpenSearch query builder for resource '.$resource->type().' must implement ResourceQueryBuilder.');
        }

        return $builder;
    }
}
