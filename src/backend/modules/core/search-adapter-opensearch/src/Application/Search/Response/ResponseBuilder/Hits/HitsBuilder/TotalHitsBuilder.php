<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Hits\HitsBuilder;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\Hits\TotalHits;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\TotalRelation;

final readonly class TotalHitsBuilder
{
    private const string INVALID_TOTAL_HITS = 'Invalid OpenSearch total hits.';

    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws OperationFailed
     */
    public function build(array $payload): TotalHits
    {
        return new TotalHits(
            value: $this->readValue(payload: $payload),
            relation: $this->readRelation(payload: $payload),
        );
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return non-negative-int
     *
     * @throws OperationFailed
     */
    private function readValue(array $payload): int
    {
        $value = $payload['value'] ?? null;

        if (!is_int($value) || $value < 0) {
            throw new OperationFailed(message: self::INVALID_TOTAL_HITS);
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws OperationFailed
     */
    private function readRelation(array $payload): TotalRelation
    {
        $value = $payload['relation'] ?? null;
        $relation = is_string($value) ? TotalRelation::tryFrom($value) : null;

        return $relation ?? throw new OperationFailed(message: self::INVALID_TOTAL_HITS);
    }
}
