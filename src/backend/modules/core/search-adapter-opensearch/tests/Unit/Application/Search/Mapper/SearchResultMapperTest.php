<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Unit\Application\Search\Mapper;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Mapper\SearchResultMapper;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Hits\HitsBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Hits\HitsBuilder\HitBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Hits\HitsBuilder\TotalHitsBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Shards\ShardsBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SearchResultMapperTest extends TestCase
{
    public function testMapsAnEmptyPageWithAnExactTotal(): void
    {
        $builder = new ResponseBuilder(
            shards: new ShardsBuilder(),
            hits: new HitsBuilder(hit: new HitBuilder(), totalHits: new TotalHitsBuilder()),
        );
        $response = $builder->build(payload: self::payload());
        $result = new SearchResultMapper()->map(response: $response);

        self::assertSame([], $result->ids);
        self::assertSame(3, $result->total);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    #[DataProvider('unmappableResponses')]
    public function testRejectsIncompleteOrInconsistentResults(array $overrides): void
    {
        $builder = new ResponseBuilder(
            shards: new ShardsBuilder(),
            hits: new HitsBuilder(hit: new HitBuilder(), totalHits: new TotalHitsBuilder()),
        );
        $response = $builder->build(payload: array_replace_recursive(self::payload(), $overrides));

        $this->expectException(OperationFailed::class);

        new SearchResultMapper()->map(response: $response);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function unmappableResponses(): iterable
    {
        yield 'timeout' => [['timed_out' => true]];
        yield 'early termination' => [['terminated_early' => true]];
        yield 'failed shard' => [['_shards' => ['successful' => 0, 'failed' => 1]]];
        yield 'inexact total' => [['hits' => ['total' => ['relation' => 'gte']]]];
        yield 'more hits than total' => [['hits' => [
            'total' => ['value' => 0],
            'hits' => [['_id' => 'one', '_index' => 'examples-v1']],
        ]]];
    }

    /**
     * @return array<string, mixed>
     */
    private static function payload(): array
    {
        return [
            'took' => 4,
            'timed_out' => false,
            '_shards' => ['total' => 1, 'successful' => 1, 'skipped' => 0, 'failed' => 0],
            'hits' => [
                'total' => ['value' => 3, 'relation' => 'eq'],
                'max_score' => null,
                'hits' => [],
            ],
        ];
    }
}
