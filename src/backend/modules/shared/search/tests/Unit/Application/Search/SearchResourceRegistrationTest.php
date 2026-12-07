<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Application\Search;

use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexingProvider;
use Orbito\Shared\Search\Application\Search\Contract\SearchIndexDefinition;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceDataMapper;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceProvider;
use Orbito\Shared\Search\Application\Search\SearchProviders;
use Orbito\Shared\Search\Application\Search\SearchResourceRegistration;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchIndex;
use PHPUnit\Framework\TestCase;

final class SearchResourceRegistrationTest extends TestCase
{
    public function testResolvesTheIndexDefinitionOnlyWhenTheIndexIsRequested(): void
    {
        $index = new SearchIndex(name: 'notes-index', fields: [], sortFields: []);
        $definition = $this->createMock(SearchIndexDefinition::class);
        $definition->expects(self::once())->method('index')->willReturn($index);
        $search = $this->createStub(SearchResourceProvider::class);
        $indexing = $this->createStub(SearchIndexingProvider::class);
        $resolved = false;
        $registration = new SearchResourceRegistration(
            index: static function () use ($definition, &$resolved): SearchIndexDefinition {
                $resolved = true;

                return $definition;
            },
            search: static fn (): SearchResourceProvider => $search,
            indexing: static fn (): SearchIndexingProvider => $indexing,
            dataMapper: static fn (): SearchResourceDataMapper => throw new \LogicException('No results are being mapped.'),
        );
        $providers = new SearchProviders();
        $providers->register(resource: 'notes', registration: $registration);

        self::assertSame($registration, $providers->find(resource: 'notes'));
        self::assertSame($search, $registration->search());
        self::assertSame($indexing, $registration->indexing());
        self::assertFalse($resolved);
        self::assertSame($index, $registration->index());
        self::assertTrue($resolved);
    }

    public function testPropagatesIndexDefinitionFailure(): void
    {
        $failure = new SearchFailed(message: 'Invalid index configuration.');
        $definition = $this->createStub(SearchIndexDefinition::class);
        $definition->method('index')->willThrowException($failure);
        $registration = new SearchResourceRegistration(
            index: static fn (): SearchIndexDefinition => $definition,
            search: static fn (): SearchResourceProvider => throw new \LogicException('Search provider is not needed to load the index.'),
            indexing: static fn (): SearchIndexingProvider => throw new \LogicException('Indexing provider is not needed to load the index.'),
            dataMapper: static fn (): SearchResourceDataMapper => throw new \LogicException('No results are being mapped.'),
        );

        $this->expectExceptionObject($failure);

        $registration->index();
    }
}
