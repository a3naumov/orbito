<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexField;

interface FieldMappingBuilder
{
    public function supports(FieldType $type): bool;

    /**
     * @return array<string, mixed>
     */
    public function build(IndexField $field): array;
}
