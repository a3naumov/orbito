<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Tests\Unit\Infrastructure\Pagination\Adapter\Laravel\Response;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Infrastructure\Pagination\Adapter\Laravel\Response\PageResponseFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PageResponseFactoryTest extends TestCase
{
    /**
     * @param list<string> $items
     * @param list<array{name: string}> $data
     */
    #[DataProvider('pages')]
    public function testReturnsTheResourcesAndPageMetadata(array $items, array $data, int $total, int $current, int $last): void
    {
        $page = new Page(items: $items, parameters: new PageParameters(page: $current, perPage: 2), total: $total);
        $response = new PageResponseFactory()->make(
            page: $page,
            request: Request::create('/api/example'),
            resource: static fn (string $name): JsonResource => new class($name) extends JsonResource {
                public function toArray(Request $request): array
                {
                    return ['name' => $this->resource];
                }
            },
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertSame([
            'data' => $data,
            'meta' => ['current_page' => $current, 'per_page' => 2, 'total' => $total, 'last_page' => $last],
        ], json_decode($response->getContent(), true, flags: \JSON_THROW_ON_ERROR));
    }

    /**
     * @return iterable<string, array{list<string>, list<array{name: string}>, int, int, int}>
     */
    public static function pages(): iterable
    {
        yield 'partial last page' => [['Example'], [['name' => 'Example']], 3, 2, 2];
        yield 'empty list' => [[], [], 0, 1, 1];
        yield 'out of range' => [[], [], 3, 3, 2];
    }
}
