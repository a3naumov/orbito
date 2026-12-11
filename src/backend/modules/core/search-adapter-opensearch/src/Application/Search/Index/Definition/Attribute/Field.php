<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final readonly class Field
{
    public function __construct(
        public string $name,
        public FieldType $type,
        public bool $searchable = false,
        public ?string $sortKey = null,
    ) {
    }
}
