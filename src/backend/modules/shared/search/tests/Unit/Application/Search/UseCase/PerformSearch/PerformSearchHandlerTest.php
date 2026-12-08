<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Application\Search\UseCase\PerformSearch;

use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\SearchResources;
use Orbito\Shared\Search\Application\Search\UseCase\PerformSearch\PerformSearchHandler;
use Orbito\Shared\Search\Application\Search\UseCase\PerformSearch\PerformSearchQuery;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use PHPUnit\Framework\TestCase;

final class PerformSearchHandlerTest extends TestCase
{
    public function testDelegatesTheQueryToTheRegisteredResource(): void
    {
        $pagination = new PageParameters(page: 2);
        $sorting = new SortParameters();
        $page = new Page(items: [['title' => 'Atlas']], parameters: $pagination, total: 25);
        $resource = $this->createMock(SearchResource::class);
        $resource->expects(self::once())->method('search')->with('atlas', $pagination, $sorting)->willReturn($page);
        $resources = new SearchResources();
        $resources->register(type: 'notes', factory: static fn (): SearchResource => $resource);
        $handler = new PerformSearchHandler(resources: $resources);

        self::assertSame($page, $handler->handle(query: new PerformSearchQuery(
            resource: 'notes',
            text: 'atlas',
            pagination: $pagination,
            sorting: $sorting,
        )));
    }

    public function testRejectsAnUnknownType(): void
    {
        $handler = new PerformSearchHandler(resources: new SearchResources());

        $this->expectException(SearchFailed::class);
        $this->expectExceptionMessage('No search provider is registered for missing.');

        $handler->handle(query: new PerformSearchQuery(
            resource: 'missing',
            text: 'atlas',
            pagination: new PageParameters(),
            sorting: new SortParameters(),
        ));
    }
}
