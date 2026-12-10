<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\Field;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\FieldMappingBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexField;

final readonly class TextFieldMappingBuilder implements FieldMappingBuilder
{
    public function __construct(
        private DefaultFieldMappingBuilder $default,
    ) {
    }

    public function supports(FieldType $type): bool
    {
        return FieldType::Text === $type;
    }

    /**
     * @return array{type: string, fields?: array{keyword: array{type: 'keyword'}}}
     */
    public function build(IndexField $field): array
    {
        $mapping = $this->default->build(field: $field);

        if (null !== $field->sortKey) {
            $mapping['fields'] = [IndexField::KEYWORD_SUBFIELD => ['type' => FieldType::Keyword->value]];
        }

        return $mapping;
    }
}
