<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Tests\Unit\Application\Search;

use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortCriterion;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortDirection;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\TextField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\MatchMode;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchCriteria;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchIndex;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchQuery;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchResult;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchSortField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\TextMatch;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\OpenSearchResource;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\OpenSearchResourceDefinition;
use PHPUnit\Framework\TestCase;

final class OpenSearchResourceSearchTest extends TestCase
{
    public function testAppliesProviderCriteriaAndReturnsAvailableRecordsInIndexOrder(): void
    {
        $pagination = new PageParameters(page: 2, perPage: 3);
        $match = new TextMatch(field: 'title', text: 'atlas', mode: MatchMode::Words);
        $criteria = new SearchCriteria(matches: [$match], filters: ['scope' => 'team-a', 'active' => false]);
        $ids = ['note-2', 'unavailable', 'note-1'];
        $firstData = ['title' => 'First'];
        $secondData = ['title' => 'Second'];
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
        $results = static function (array $foundIds, SearchCriteria $usedCriteria) use ($ids, $criteria, $firstData, $secondData): array {
            self::assertSame($ids, $foundIds);
            self::assertSame($criteria, $usedCriteria);

            return ['note-1' => $firstData, 'note-2' => $secondData];
        };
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

        $resource = $this->resource(engine: $engine, criteria: $criteria, index: $index, results: $results);
        $page = $resource->search(
            text: 'atlas',
            pagination: $pagination,
            sorting: new SortParameters(criteria: [
                new SortCriterion(field: 'title', direction: SortDirection::Descending),
                new SortCriterion(field: 'reference', direction: SortDirection::Ascending),
            ]),
        );

        self::assertSame([$secondData, $firstData], $page->items);
        self::assertSame($pagination, $page->parameters);
        self::assertSame(8, $page->total);
    }

    public function testUsesRelevanceByDefaultAndSkipsLoadingRecordsForAnEmptyPage(): void
    {
        $pagination = new PageParameters(page: 2);
        $match = new TextMatch(field: 'title', text: 'atlas', mode: MatchMode::Words);
        $criteria = new SearchCriteria(matches: [$match], filters: []);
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

        $page = $this->resource(engine: $engine, criteria: $criteria)->search(
            text: 'atlas',
            pagination: $pagination,
            sorting: new SortParameters(),
        );

        self::assertSame([], $page->items);
        self::assertSame(1, $page->total);
    }

    public function testRejectsAnUnknownSortFieldBeforeCallingTheEngine(): void
    {
        $match = new TextMatch(field: 'title', text: 'atlas', mode: MatchMode::Words);
        $criteria = new SearchCriteria(matches: [$match], filters: []);
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::never())->method('search');

        $this->expectException(SearchFailed::class);
        $this->expectExceptionMessage('Unsupported search sort field.');

        $this->resource(engine: $engine, criteria: $criteria)->search(
            text: 'atlas',
            pagination: new PageParameters(),
            sorting: new SortParameters(criteria: [new SortCriterion(field: 'missing', direction: SortDirection::Ascending)]),
        );
    }

    private function resource(
        SearchEngine $engine,
        SearchCriteria $criteria,
        ?SearchIndex $index = null,
        ?\Closure $results = null,
    ): OpenSearchResource {
        return new OpenSearchResource(
            engine: $engine,
            definition: new OpenSearchResourceDefinition(
                index: static fn (): SearchIndex => $index ?? new SearchIndex(name: 'notes-index', fields: [], sortFields: []),
                criteria: static function (string $text) use ($criteria): SearchCriteria {
                    self::assertSame('atlas', $text);

                    return $criteria;
                },
                results: $results ?? static fn (): never => throw new \LogicException('No results are being loaded.'),
                document: static fn (): never => throw new \LogicException('Search does not load index documents.'),
                idsAfter: static fn (): never => throw new \LogicException('Search does not scan IDs.'),
            ),
        );
    }
}
