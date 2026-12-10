<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Unit\Application\Search\Response;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Hits\HitsBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Hits\HitsBuilder\HitBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Hits\HitsBuilder\TotalHitsBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Shards\ShardsBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\TotalRelation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ResponseBuilderTest extends TestCase
{
    private ResponseBuilder $builder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->builder = new ResponseBuilder(
            shards: new ShardsBuilder(),
            hits: new HitsBuilder(hit: new HitBuilder(), totalHits: new TotalHitsBuilder()),
        );
    }

    public function testPreservesSearchMetadataAndOrderedHits(): void
    {
        $response = $this->builder->build(payload: self::payload());

        self::assertSame(4, $response->took);
        self::assertFalse($response->timedOut);
        self::assertFalse($response->terminatedEarly);
        self::assertSame(
            ['total' => 2, 'successful' => 2, 'skipped' => 1, 'failed' => 0],
            get_object_vars($response->shards),
        );
        self::assertSame(3, $response->hits->total->value);
        self::assertSame(TotalRelation::Exact, $response->hits->total->relation);
        self::assertSame(1.5, $response->hits->maxScore);
        self::assertSame(['two', 'one'], array_column($response->hits->hits, 'id'));
        self::assertSame('examples-v1', $response->hits->hits[0]->index);
        self::assertSame(1.5, $response->hits->hits[0]->score);
        self::assertSame([2, 'example'], $response->hits->hits[0]->sort);
        self::assertNull($response->hits->hits[1]->score);
        self::assertSame([], $response->hits->hits[1]->sort);
    }

    public function testKeepsTheTotalWhenThePageIsEmpty(): void
    {
        $payload = self::payload();
        $payload['hits']['max_score'] = null;
        $payload['hits']['hits'] = [];
        $response = $this->builder->build(payload: $payload);

        self::assertSame([], $response->hits->hits);
        self::assertNull($response->hits->maxScore);
        self::assertSame(3, $response->hits->total->value);
    }

    public function testRepresentsPartialResponsesWithAnInexactTotal(): void
    {
        $payload = self::payload();
        $payload['timed_out'] = true;
        $payload['terminated_early'] = true;
        $payload['_shards']['successful'] = 1;
        $payload['_shards']['failed'] = 1;
        $payload['hits']['total']['relation'] = 'gte';
        $response = $this->builder->build(payload: $payload);

        self::assertTrue($response->timedOut);
        self::assertTrue($response->terminatedEarly);
        self::assertSame(1, $response->shards->failed);
        self::assertSame(TotalRelation::LowerBound, $response->hits->total->relation);
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('invalidPayloads')]
    public function testRejectsMalformedResponses(array $payload): void
    {
        $this->expectException(OperationFailed::class);

        $this->builder->build(payload: $payload);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidPayloads(): iterable
    {
        yield 'missing response structure' => [[]];
        yield 'invalid timeout flag' => [array_replace(self::payload(), ['timed_out' => 'false'])];
        yield 'invalid shard count' => [array_replace_recursive(self::payload(), ['_shards' => ['failed' => -1]])];
        yield 'invalid relation' => [array_replace_recursive(self::payload(), ['hits' => ['total' => ['relation' => 'unknown']]])];
        yield 'negative total' => [array_replace_recursive(self::payload(), ['hits' => ['total' => ['value' => -1]]])];
        yield 'invalid ID' => [array_replace_recursive(self::payload(), ['hits' => ['hits' => [['_id' => 2]]]])];
        yield 'invalid score' => [array_replace_recursive(self::payload(), ['hits' => ['hits' => [['_score' => 'high']]]])];
        yield 'invalid sort' => [array_replace_recursive(self::payload(), ['hits' => ['hits' => [['sort' => [['x']]]]]])];
    }

    /**
     * @return array<string, mixed>
     */
    private static function payload(): array
    {
        return [
            'took' => 4,
            'timed_out' => false,
            '_shards' => ['total' => 2, 'successful' => 2, 'skipped' => 1, 'failed' => 0],
            'hits' => [
                'total' => ['value' => 3, 'relation' => 'eq'],
                'max_score' => 1.5,
                'hits' => [
                    ['_id' => 'two', '_index' => 'examples-v1', '_score' => 1.5, 'sort' => [2, 'example']],
                    ['_id' => 'one', '_index' => 'examples-v1', '_score' => null],
                ],
            ],
        ];
    }
}
