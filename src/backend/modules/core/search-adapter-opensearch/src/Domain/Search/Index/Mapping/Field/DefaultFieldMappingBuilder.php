<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\Field;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\FieldMappingBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexField;

final readonly class DefaultFieldMappingBuilder implements FieldMappingBuilder
{
    public function supports(FieldType $type): bool
    {
        return true;
    }

    /**
     * @return array{type: string}
     */
    public function build(IndexField $field): array
    {
        return ['type' => $field->type->value];
    }
}
