<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Field;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Index;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\SearchResourceNotConfigured;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexField;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;

final readonly class AttributeIndexDefinitionReader implements IndexDefinitionReader
{
    /**
     * @throws SearchResourceNotConfigured
     * @throws InvalidIndexDefinition
     */
    public function readForResource(SearchResource $resource): IndexDefinition
    {
        $attribute = new \ReflectionClass($resource)->getAttributes(OpenSearchResource::class)[0]
            ?? throw new SearchResourceNotConfigured(message: 'No OpenSearchResource attribute is declared for resource '.$resource->type().'.');

        return $this->read(indexClass: $attribute->newInstance()->indexDefinition);
    }

    /**
     * @param class-string $indexClass
     *
     * @throws InvalidIndexDefinition
     */
    public function read(string $indexClass): IndexDefinition
    {
        $class = new \ReflectionClass($indexClass);
        $attribute = $class->getAttributes(Index::class)[0]
            ?? throw new InvalidIndexDefinition(message: 'Missing Index attribute on '.$indexClass.'.');
        $index = $attribute->newInstance();

        $fields = [];

        foreach ($class->getProperties() as $property) {
            $attribute = $property->getAttributes(Field::class)[0] ?? null;

            if (null === $attribute) {
                continue;
            }

            if ($property->isStatic()) {
                throw new InvalidIndexDefinition(message: 'OpenSearch field '.$indexClass.'::$'.$property->getName().' must be an instance property.');
            }

            $field = $attribute->newInstance();
            $fields[] = new IndexField(
                name: $property->getName(),
                type: $field->type,
                searchable: $field->searchable,
                sortKey: $field->sortKey,
            );
        }

        return new IndexDefinition(index: $index->name, fields: $fields);
    }
}
