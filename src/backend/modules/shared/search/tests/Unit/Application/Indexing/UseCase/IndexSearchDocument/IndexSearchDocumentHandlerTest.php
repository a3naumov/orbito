<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Application\Indexing\UseCase\IndexSearchDocument;

use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexingProvider;
use Orbito\Shared\Search\Application\Indexing\SearchIndexer;
use Orbito\Shared\Search\Application\Indexing\UseCase\IndexSearchDocument\IndexSearchDocumentHandler;
use Orbito\Shared\Search\Application\Indexing\UseCase\IndexSearchDocument\IndexSearchDocumentMessage;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\Contract\SearchIndexDefinition;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceDataMapper;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceProvider;
use Orbito\Shared\Search\Application\Search\SearchProviders;
use Orbito\Shared\Search\Application\Search\SearchResourceRegistration;
use Orbito\Shared\Search\Domain\Indexing\ValueObject\SearchDocumentVersion;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\BooleanField;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\TextField;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchIndex;
use PHPUnit\Framework\TestCase;

final class IndexSearchDocumentHandlerTest extends TestCase
{
    public function testReloadsIndexVersionAndCurrentDocumentAfterAWriteConflict(): void
    {
        $versions = [
            new SearchDocumentVersion(sequenceNumber: 3, primaryTerm: 1),
            new SearchDocumentVersion(sequenceNumber: 4, primaryTerm: 1),
        ];
        $events = [];
        $draft = self::createConfiguredStub(SearchResource::class, ['toIndexResource' => ['title' => 'Draft']]);
        $published = self::createConfiguredStub(SearchResource::class, ['toIndexResource' => ['title' => 'Published']]);
        $resources = [$draft, $published];
        $provider = $this->createMock(SearchIndexingProvider::class);
        $provider->expects(self::exactly(2))->method('resource')->with('note-1')->willReturnCallback(
            static function () use (&$events, &$resources): SearchResource {
                $resource = array_shift($resources);
                $events[] = ['source', $resource];

                return $resource;
            },
        );
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::once())->method('ensureIndex')->with('notes-index', [
            new KeywordField(name: 'id'),
            new BooleanField(name: 'active'),
            new TextField(name: 'title'),
        ]);
        $versionRead = 0;
        $engine->expects(self::exactly(2))->method('documentVersion')->with('notes-index', 'note-1')->willReturnCallback(
            static function () use (&$events, &$versionRead, $versions): SearchDocumentVersion {
                $version = $versions[$versionRead++];
                $events[] = ['version', $version];

                return $version;
            },
        );
        $engine->expects(self::exactly(2))->method('put')->willReturnCallback(
            static function (string $index, string $id, SearchDocumentVersion $version, array $document) use (&$events, $versions): bool {
                $events[] = ['write', $index, $id, $version, $document];

                return $versions[1] === $version;
            },
        );

        $this->indexNote(engine: $engine, provider: $provider);

        self::assertSame([
            ['version', $versions[0]],
            ['source', $draft],
            ['write', 'notes-index', 'note-1', $versions[0], ['id' => 'note-1', 'active' => true, 'title' => 'Draft']],
            ['version', $versions[1]],
            ['source', $published],
            ['write', 'notes-index', 'note-1', $versions[1], ['id' => 'note-1', 'active' => true, 'title' => 'Published']],
        ], $events);
    }

    public function testMarksAnUnavailableDocumentAsInactive(): void
    {
        $version = new SearchDocumentVersion(sequenceNumber: 8, primaryTerm: 1);
        $provider = $this->createStub(SearchIndexingProvider::class);
        $provider->method('resource')->willReturn(null);
        $engine = $this->createMock(SearchEngine::class);
        $engine->method('documentVersion')->willReturn($version);
        $engine->expects(self::once())->method('put')->with('notes-index', 'note-1', $version, ['active' => false])->willReturn(true);

        $this->indexNote(engine: $engine, provider: $provider);
    }

    public function testThrowsAfterRepeatedWriteConflicts(): void
    {
        $resource = self::createConfiguredStub(SearchResource::class, ['toIndexResource' => ['title' => 'Atlas']]);
        $provider = $this->createStub(SearchIndexingProvider::class);
        $provider->method('resource')->willReturn($resource);
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::exactly(3))->method('put')->willReturn(false);

        $this->expectException(SearchFailed::class);
        $this->expectExceptionMessage('Search document changed during indexing.');

        $this->indexNote(engine: $engine, provider: $provider);
    }

    private function indexNote(SearchEngine $engine, SearchIndexingProvider $provider): void
    {
        $definition = self::createConfiguredStub(SearchIndexDefinition::class, [
            'index' => new SearchIndex(name: 'notes-index', fields: [new TextField(name: 'title')], sortFields: []),
        ]);
        $providers = new SearchProviders();
        $providers->register(
            resource: 'notes',
            registration: new SearchResourceRegistration(
                index: static fn (): SearchIndexDefinition => $definition,
                search: static fn (): SearchResourceProvider => throw new \LogicException('Indexing must not resolve the search provider.'),
                indexing: static fn (): SearchIndexingProvider => $provider,
                dataMapper: static fn (): SearchResourceDataMapper => throw new \LogicException('Indexing must not resolve the data mapper.'),
            ),
        );
        $handler = new IndexSearchDocumentHandler(indexer: new SearchIndexer(engine: $engine, providers: $providers));
        $handler->handle(message: new IndexSearchDocumentMessage(resource: 'notes', id: 'note-1'));
    }
}
