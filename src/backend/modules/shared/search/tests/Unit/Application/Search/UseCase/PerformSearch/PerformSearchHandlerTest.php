<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Application\Search\UseCase\PerformSearch;

use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Exception\SearchResourceNotFound;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;
use Orbito\Shared\Search\Application\Search\UseCase\PerformSearch\PerformSearchHandler;
use Orbito\Shared\Search\Application\Search\UseCase\PerformSearch\PerformSearchQuery;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchResult;
use PHPUnit\Framework\TestCase;

final class PerformSearchHandlerTest extends TestCase
{
    public function testDelegatesToTheEngineWithTheRegisteredResourceAndOriginalQuery(): void
    {
        $resources = new SearchResourceRegistry();
        $resource = $this->createStub(SearchResource::class);
        $resource->method('type')->willReturn('projects');
        $resources->register(resource: $resource);
        $searchQuery = $this->searchQuery(resource: 'projects');
        $result = new SearchResult(ids: ['project-2', 'project-1'], total: 2);
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::once())
            ->method('search')
            ->with(self::identicalTo($resource), self::identicalTo($searchQuery))
            ->willReturn($result);

        $handler = new PerformSearchHandler(resources: $resources, engine: $engine);

        self::assertSame($result, $handler->handle(query: new PerformSearchQuery(searchQuery: $searchQuery)));
    }

    public function testRejectsAnUnknownResourceBeforeCallingTheEngine(): void
    {
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::never())->method('search');
        $handler = new PerformSearchHandler(resources: new SearchResourceRegistry(), engine: $engine);

        $this->expectException(SearchResourceNotFound::class);

        $handler->handle(query: new PerformSearchQuery(searchQuery: $this->searchQuery(resource: 'unknown')));
    }

    private function searchQuery(string $resource): SearchQuery
    {
        return new SearchQuery(
            resource: $resource,
            query: 'atlas',
            pagination: new PageParameters(),
            sorting: new SortParameters(),
        );
    }
}
