<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject;

use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\SearchField;

final readonly class SearchIndex
{
    /**
     * @param list<SearchField>     $fields
     * @param list<SearchSortField> $sortFields
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public string $name,
        public array $fields,
        public array $sortFields,
    ) {
        $names = array_map(static fn (SearchField $field): string => $field->name(), $fields);

        if (count($names) !== count(array_unique($names))) {
            throw new \InvalidArgumentException('Field names must be unique within search index '.$name.'.');
        }

        $sortNames = $this->sortFieldNames();

        if (count($sortNames) !== count(array_unique($sortNames))) {
            throw new \InvalidArgumentException('Sort field names must be unique within search index '.$name.'.');
        }

        foreach ($sortFields as $sortField) {
            if (!in_array($sortField->field, $fields, true)) {
                throw new \InvalidArgumentException('Sort field '.$sortField->name.' must use a field defined in search index '.$name.'.');
            }
        }
    }

    /**
     * @return list<string>
     */
    public function sortFieldNames(): array
    {
        return array_map(static fn (SearchSortField $field): string => $field->name, $this->sortFields);
    }

    public function sortField(string $name): ?SearchSortField
    {
        foreach ($this->sortFields as $field) {
            if ($name === $field->name) {
                return $field;
            }
        }

        return null;
    }
}
