<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Unit\Application\Search\Index;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Index;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader\AttributeIndexDefinitionReader;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use PHPUnit\Framework\TestCase;

final class AttributeIndexDefinitionReaderTest extends TestCase
{
    public function testRejectsMissingIndexAttributes(): void
    {
        $this->expectException(InvalidIndexDefinition::class);
        $this->expectExceptionMessage('Missing Index attribute on '.\stdClass::class.'.');

        new AttributeIndexDefinitionReader()->read(indexClass: \stdClass::class);
    }

    public function testRejectsIndexDefinitionsWithoutFields(): void
    {
        $this->expectException(InvalidIndexDefinition::class);
        $this->expectExceptionMessage('OpenSearch index examples must define at least one field.');

        new AttributeIndexDefinitionReader()->read(indexClass: IndexWithoutFields::class);
    }
}

#[Index(name: 'examples')]
final readonly class IndexWithoutFields
{
}
