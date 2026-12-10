<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\Field\DefaultFieldMappingBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;

final readonly class IndexMappingBuilder
{
    public const string TAG = 'opensearch.index-field-mapping-handlers';

    /**
     * @var list<FieldMappingBuilder>
     */
    private array $fieldBuilders;

    /**
     * @param iterable<FieldMappingBuilder> $fieldBuilders
     */
    public function __construct(
        private DefaultFieldMappingBuilder $fallback,
        iterable $fieldBuilders = [],
    ) {
        $this->fieldBuilders = iterator_to_array($fieldBuilders, preserve_keys: false);
    }

    /**
     * @return array{properties: array<string, array<string, mixed>>}
     */
    public function build(IndexDefinition $definition): array
    {
        $properties = [];

        foreach ($definition->fields as $field) {
            $properties[$field->name] = $this->fieldBuilderFor(type: $field->type)->build(field: $field);
        }

        return ['properties' => $properties];
    }

    private function fieldBuilderFor(FieldType $type): FieldMappingBuilder
    {
        foreach ($this->fieldBuilders as $builder) {
            if ($builder->supports(type: $type)) {
                return $builder;
            }
        }

        return $this->fallback;
    }
}
