<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;

final readonly class IndexDefinition
{
    /**
     * @var list<string>
     */
    public array $searchFields;

    /**
     * @var array<string, string>
     */
    public array $sortFields;

    /**
     * @param list<IndexField> $fields
     *
     * @throws InvalidIndexDefinition
     */
    public function __construct(
        public string $index,
        public array $fields,
    ) {
        if ('' === trim($index)) {
            throw new InvalidIndexDefinition(message: 'The OpenSearch index name must be non-empty.');
        }

        if ([] === $fields) {
            throw new InvalidIndexDefinition(message: 'OpenSearch index '.$index.' must define at least one field.');
        }

        $fieldNames = [];
        $searchFields = [];
        $sortFields = [];

        foreach ($fields as $field) {
            if (isset($fieldNames[$field->name])) {
                throw new InvalidIndexDefinition(message: 'Duplicate OpenSearch field '.$field->name.' in index '.$index.'.');
            }

            $fieldNames[$field->name] = true;

            if ($field->searchable) {
                $searchFields[] = $field->name;
            }

            if (null !== $field->sortKey) {
                if (isset($sortFields[$field->sortKey])) {
                    throw new InvalidIndexDefinition(message: 'Duplicate OpenSearch sort key '.$field->sortKey.' in index '.$index.'.');
                }

                $sortFields[$field->sortKey] = $field->sortField();
            }
        }

        $this->searchFields = $searchFields;
        $this->sortFields = $sortFields;
    }
}
