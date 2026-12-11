<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Field;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDocument;

final class IndexDocumentSourceMapper
{
    /**
     * @var array<class-string, array<string, string>>
     */
    private array $fieldNames = [];

    public function __construct(
        private readonly IndexDefinitionReader $definitions,
    ) {
    }

    /**
     * @param IndexDocument<covariant object> $document
     *
     * @return array<string, mixed>
     *
     * @throws InvalidIndexDefinition
     * @throws OperationFailed
     */
    public function map(IndexDocument $document, string $index): array
    {
        $indexClass = $document->source::class;
        $fields = $this->fieldNames[$indexClass] ??= $this->readFieldNames(indexClass: $indexClass);
        $properties = get_object_vars($document->source);

        $source = [];

        foreach ($fields as $property => $field) {
            if (!array_key_exists($property, $properties)) {
                throw new OperationFailed(message: sprintf('Document %s for OpenSearch index %s is missing field %s.', $document->id, $index, $field));
            }

            $source[$field] = $properties[$property];
        }

        return $source;
    }

    /**
     * @param class-string $indexClass
     *
     * @return array<string, string>
     *
     * @throws InvalidIndexDefinition
     */
    private function readFieldNames(string $indexClass): array
    {
        // Validate the index schema before reading the names used for document writes.
        $this->definitions->read(indexClass: $indexClass);

        $fields = [];

        foreach (new \ReflectionClass($indexClass)->getProperties() as $property) {
            $attribute = $property->getAttributes(Field::class)[0] ?? null;

            if (null !== $attribute) {
                $fields[$property->getName()] = $attribute->newInstance()->name;
            }
        }

        return $fields;
    }
}
