<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Unit\Application\Search\Index;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Field;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Index;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader\AttributeIndexDefinitionReader;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute\OpenSearchResourceAttributeReader;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\Field\DefaultFieldMappingBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\IndexMappingBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use PHPUnit\Framework\TestCase;

final class AttributeIndexDefinitionReaderTest extends TestCase
{
    public function testUsesTheDeclaredNameForMappingSearchAndSort(): void
    {
        $definition = $this->reader()->read(indexClass: IndexWithRenamedField::class);
        $mapping = new IndexMappingBuilder(fallback: new DefaultFieldMappingBuilder())->build(definition: $definition);

        self::assertSame('display_name', $definition->fields[0]->name);
        self::assertSame(['display_name'], $definition->searchFields);
        self::assertSame(['name' => 'display_name'], $definition->sortFields);
        self::assertSame(['properties' => ['display_name' => ['type' => 'keyword']]], $mapping);
    }

    public function testRejectsMissingIndexAttributes(): void
    {
        $this->expectException(InvalidIndexDefinition::class);
        $this->expectExceptionMessage('Missing Index attribute on '.\stdClass::class.'.');

        $this->reader()->read(indexClass: \stdClass::class);
    }

    public function testRejectsIndexDefinitionsWithoutFields(): void
    {
        $this->expectException(InvalidIndexDefinition::class);
        $this->expectExceptionMessage('OpenSearch index examples must define at least one field.');

        $this->reader()->read(indexClass: IndexWithoutFields::class);
    }

    private function reader(): AttributeIndexDefinitionReader
    {
        return new AttributeIndexDefinitionReader(attributes: new OpenSearchResourceAttributeReader());
    }
}

#[Index(name: 'examples')]
final readonly class IndexWithoutFields
{
}

#[Index(name: 'examples')]
final readonly class IndexWithRenamedField
{
    public function __construct(
        #[Field(name: 'display_name', type: FieldType::Keyword, searchable: true, sortKey: 'name')]
        public string $displayName,
    ) {
    }
}
