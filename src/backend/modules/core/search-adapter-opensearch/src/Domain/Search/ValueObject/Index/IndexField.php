<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;

final readonly class IndexField
{
    public const string KEYWORD_SUBFIELD = 'keyword';

    /**
     * @throws InvalidIndexDefinition
     */
    public function __construct(
        public string $name,
        public FieldType $type,
        public bool $searchable = false,
        public ?string $sortKey = null,
    ) {
        if ('' === trim($name)) {
            throw new InvalidIndexDefinition(message: 'An OpenSearch field name must be non-empty.');
        }

        if (null !== $sortKey && '' === trim($sortKey)) {
            throw new InvalidIndexDefinition(message: 'The sort key for OpenSearch field '.$name.' must be non-empty.');
        }
    }

    public function sortField(): string
    {
        return FieldType::Text === $this->type ? $this->name.'.'.self::KEYWORD_SUBFIELD : $this->name;
    }
}
