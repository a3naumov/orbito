<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\SearchResourceNotConfigured;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;

final readonly class OpenSearchResourceAttributeReader
{
    /**
     * @throws SearchResourceNotConfigured
     */
    public function read(SearchResource $resource): OpenSearchResource
    {
        $attribute = new \ReflectionClass($resource)->getAttributes(OpenSearchResource::class)[0]
            ?? throw new SearchResourceNotConfigured(message: 'No OpenSearchResource attribute is declared for resource '.$resource->type().'.');

        return $attribute->newInstance();
    }
}
