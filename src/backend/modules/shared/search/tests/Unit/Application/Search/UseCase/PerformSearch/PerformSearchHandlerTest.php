<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Application\Search\UseCase\PerformSearch;

use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortCriterion;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortDirection;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexingProvider;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\Contract\SearchIndexDefinition;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceDataMapper;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceProvider;
use Orbito\Shared\Search\Application\Search\SearchProviders;
use Orbito\Shared\Search\Application\Search\SearchResourceCollection;
use Orbito\Shared\Search\Application\Search\SearchResourceRegistration;
use Orbito\Shared\Search\Application\Search\UseCase\PerformSearch\PerformSearchHandler;
use Orbito\Shared\Search\Application\Search\UseCase\PerformSearch\PerformSearchQuery;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\TextField;
use Orbito\Shared\Search\Domain\Search\ValueObject\MatchMode;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchCriteria;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchIndex;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchResult;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchSortField;
use Orbito\Shared\Search\Domain\Search\ValueObject\TextMatch;
use PHPUnit\Framework\TestCase;

final class PerformSearchHandlerTest extends TestCase
{
    public function testAppliesProviderCriteriaAndReturnsAvailableRecordsInIndexOrder(): void
    {
        $pagination = new PageParameters(page: 2, perPage: 3);
        $match = new TextMatch(field: 'title', text: 'atlas', mode: MatchMode::Words);
        $criteria = new SearchCriteria(matches: [$match], filters: ['scope' => 'team-a', 'active' => false]);
        $ids = ['note-2', 'unavailable', 'note-1'];
        $first = $this->createMock(SearchResource::class);
        $first->expects(self::never())->method('toIndexResource');
        $second = $this->createMock(SearchResource::class);
        $second->expects(self::never())->method('toIndexResource');
        $firstData = (object) ['title' => 'First'];
        $secondData = (object) ['title' => 'Second'];
        $mapper = $this->createMock(SearchResourceDataMapper::class);
        $mapper->expects(self::exactly(2))->method('map')->willReturnMap([
            [$first, $firstData],
            [$second, $secondData],
        ]);
        $keyword = new KeywordField(name: 'keyword');
        $title = new TextField(name: 'title', subfields: [$keyword]);
        $reference = new KeywordField(name: 'ref');
        $index = new SearchIndex(
            name: 'notes-index',
            fields: [$title, $reference],
            sortFields: [
                new SearchSortField(name: 'title', field: $title, subfield: $keyword),
                new SearchSortField(name: 'reference', field: $reference),
            ],
        );
        $provider = $this->createMock(SearchResourceProvider::class);
        $provider->expects(self::once())->method('criteria')->with('atlas')->willReturn($criteria);
        $provider->expects(self::once())->method('results')->with($ids, $criteria)->willReturn(new SearchResourceCollection(resources: [
            'note-1' => $first,
            'note-2' => $second,
        ]));
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::once())->method('search')->with('notes-index', new SearchQuery(
            matches: [$match],
            filters: ['active' => true, 'scope' => 'team-a'],
            pagination: $pagination,
            order: [
                new SortCriterion(field: 'title.keyword', direction: SortDirection::Descending),
                new SortCriterion(field: 'ref', direction: SortDirection::Ascending),
                new SortCriterion(field: 'id', direction: SortDirection::Ascending),
            ],
        ))->willReturn(new SearchResult(ids: $ids, total: 8));

        $page = $this->handler(engine: $engine, provider: $provider, index: $index, mapper: $mapper)->handle(query: new PerformSearchQuery(
            resource: 'notes',
            text: 'atlas',
            pagination: $pagination,
            sorting: new SortParameters(criteria: [
                new SortCriterion(field: 'title', direction: SortDirection::Descending),
                new SortCriterion(field: 'reference', direction: SortDirection::Ascending),
            ]),
        ));

        self::assertSame([$secondData, $firstData], $page->items);
        self::assertSame($pagination, $page->parameters);
        self::assertSame(8, $page->total);
    }

    public function testUsesRelevanceByDefaultAndSkipsLoadingRecordsForAnEmptyPage(): void
    {
        $pagination = new PageParameters(page: 2);
        $match = new TextMatch(field: 'title', text: 'atlas', mode: MatchMode::Words);
        $provider = $this->createMock(SearchResourceProvider::class);
        $provider->method('criteria')->willReturn(new SearchCriteria(matches: [$match], filters: []));
        $provider->expects(self::never())->method('results');
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::once())->method('search')->with('notes-index', new SearchQuery(
            matches: [$match],
            filters: ['active' => true],
            pagination: $pagination,
            order: [
                new SortCriterion(field: '_score', direction: SortDirection::Descending),
                new SortCriterion(field: 'id', direction: SortDirection::Ascending),
            ],
        ))->willReturn(new SearchResult(ids: [], total: 1));

        $page = $this->handler(engine: $engine, provider: $provider)->handle(query: new PerformSearchQuery(
            resource: 'notes',
            text: 'atlas',
            pagination: $pagination,
            sorting: new SortParameters(),
        ));

        self::assertSame([], $page->items);
        self::assertSame(1, $page->total);
    }

    public function testRejectsAnUnknownResourceBeforeCallingTheEngine(): void
    {
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::never())->method('search');
        $handler = new PerformSearchHandler(engine: $engine, providers: new SearchProviders());

        $this->expectException(SearchFailed::class);
        $this->expectExceptionMessage('No search provider is registered for missing.');

        $handler->handle(query: new PerformSearchQuery(
            resource: 'missing',
            text: 'atlas',
            pagination: new PageParameters(),
            sorting: new SortParameters(),
        ));
    }

    public function testRejectsAnUnknownSortFieldBeforeCallingTheEngine(): void
    {
        $match = new TextMatch(field: 'title', text: 'atlas', mode: MatchMode::Words);
        $provider = $this->createStub(SearchResourceProvider::class);
        $provider->method('criteria')->willReturn(new SearchCriteria(matches: [$match], filters: []));
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::never())->method('search');

        $this->expectException(SearchFailed::class);
        $this->expectExceptionMessage('Unsupported search sort field.');

        $this->handler(engine: $engine, provider: $provider)->handle(query: new PerformSearchQuery(
            resource: 'notes',
            text: 'atlas',
            pagination: new PageParameters(),
            sorting: new SortParameters(criteria: [new SortCriterion(field: 'missing', direction: SortDirection::Ascending)]),
        ));
    }

    private function handler(
        SearchEngine $engine,
        SearchResourceProvider $provider,
        ?SearchIndex $index = null,
        ?SearchResourceDataMapper $mapper = null,
    ): PerformSearchHandler {
        $definition = self::createConfiguredStub(SearchIndexDefinition::class, [
            'index' => $index ?? new SearchIndex(name: 'notes-index', fields: [], sortFields: []),
        ]);
        $providers = new SearchProviders();
        $providers->register(
            resource: 'notes',
            registration: new SearchResourceRegistration(
                index: static fn (): SearchIndexDefinition => $definition,
                search: static fn (): SearchResourceProvider => $provider,
                indexing: static fn (): SearchIndexingProvider => throw new \LogicException('Search must not resolve the indexing provider.'),
                dataMapper: static fn (): SearchResourceDataMapper => $mapper ?? throw new \LogicException('No results are being mapped.'),
            ),
        );

        return new PerformSearchHandler(engine: $engine, providers: $providers);
    }
}
