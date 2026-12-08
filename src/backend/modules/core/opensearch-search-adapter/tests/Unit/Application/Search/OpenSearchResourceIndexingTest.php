<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Tests\Unit\Application\Search;

use Orbito\Core\OpenSearchSearchAdapter\Application\Search\Contract\SearchEngine;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\OpenSearchResource;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\OpenSearchResourceDefinition;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Indexing\ValueObject\SearchDocumentVersion;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\BooleanField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\TextField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchIndex;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use PHPUnit\Framework\TestCase;

final class OpenSearchResourceIndexingTest extends TestCase
{
    public function testReloadsIndexVersionAndCurrentDocumentAfterAWriteConflict(): void
    {
        $versions = [
            new SearchDocumentVersion(sequenceNumber: 3, primaryTerm: 1),
            new SearchDocumentVersion(sequenceNumber: 4, primaryTerm: 1),
        ];
        $events = [];
        $draft = ['title' => 'Draft'];
        $published = ['title' => 'Published'];
        $documents = [$draft, $published];
        $document = static function (string $id) use (&$events, &$documents): ?array {
            self::assertSame('note-1', $id);
            $source = array_shift($documents);
            $events[] = ['source', $source];

            return $source;
        };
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

        $this->resource(engine: $engine, document: $document)->synchronize(id: 'note-1');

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
        $engine = $this->createMock(SearchEngine::class);
        $engine->method('documentVersion')->willReturn($version);
        $engine->expects(self::once())->method('put')->with('notes-index', 'note-1', $version, ['active' => false])->willReturn(true);

        $this->resource(engine: $engine, document: static fn (): null => null)->synchronize(id: 'note-1');
    }

    public function testThrowsAfterRepeatedWriteConflicts(): void
    {
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::exactly(3))->method('put')->willReturn(false);

        $this->expectException(SearchFailed::class);
        $this->expectExceptionMessage('Search document changed during indexing.');

        $this->resource(engine: $engine, document: static fn (): array => ['title' => 'Atlas'])->synchronize(id: 'note-1');
    }

    public function testSystemFieldsTakePrecedenceOverProviderFields(): void
    {
        $title = new TextField(name: 'title');
        $index = new SearchIndex(
            name: 'notes-index',
            fields: [$title, new TextField(name: 'id'), new KeywordField(name: 'active')],
            sortFields: [],
        );
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::once())->method('ensureIndex')->with('notes-index', [
            new KeywordField(name: 'id'),
            new BooleanField(name: 'active'),
            $title,
        ]);

        $this->resource(engine: $engine, document: static fn (): null => null, index: $index)->prepareReindex();
    }

    private function resource(SearchEngine $engine, \Closure $document, ?SearchIndex $index = null): OpenSearchResource
    {
        return new OpenSearchResource(
            engine: $engine,
            definition: new OpenSearchResourceDefinition(
                index: static fn (): SearchIndex => $index ?? new SearchIndex(name: 'notes-index', fields: [new TextField(name: 'title')], sortFields: []),
                criteria: static fn (): never => throw new \LogicException('Indexing does not use search criteria.'),
                results: static fn (): never => throw new \LogicException('Indexing does not load search results.'),
                document: $document,
                idsAfter: static fn (): never => throw new \LogicException('Single-document indexing does not scan IDs.'),
            ),
        );
    }
}
