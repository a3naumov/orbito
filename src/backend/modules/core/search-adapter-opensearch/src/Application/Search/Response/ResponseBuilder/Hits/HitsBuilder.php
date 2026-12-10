<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Hits;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Hits\HitsBuilder\HitBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Hits\HitsBuilder\TotalHitsBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\Hits;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\Hits\Hit;

final readonly class HitsBuilder
{
    private const string INVALID_HITS = 'Invalid OpenSearch hits.';

    public function __construct(
        private HitBuilder $hit,
        private TotalHitsBuilder $totalHits,
    ) {
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws OperationFailed
     */
    public function build(array $payload): Hits
    {
        $total = $this->readTotalSection(payload: $payload);
        $maxScore = $this->readMaxScore(payload: $payload);
        $hits = $this->readHits(payload: $payload);

        return new Hits(
            total: $this->totalHits->build(payload: $total),
            maxScore: $maxScore,
            hits: $hits,
        );
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return array<array-key, mixed>
     *
     * @throws OperationFailed
     */
    private function readTotalSection(array $payload): array
    {
        $total = $payload['total'] ?? null;

        if (!is_array($total)) {
            throw new OperationFailed(message: self::INVALID_HITS);
        }

        return $total;
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws OperationFailed
     */
    private function readMaxScore(array $payload): ?float
    {
        $maxScore = $payload['max_score'] ?? null;

        if (null !== $maxScore && !is_int($maxScore) && !is_float($maxScore)) {
            throw new OperationFailed(message: self::INVALID_HITS);
        }

        return null === $maxScore ? null : (float) $maxScore;
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return list<Hit>
     *
     * @throws OperationFailed
     */
    private function readHits(array $payload): array
    {
        $documents = $payload['hits'] ?? null;

        if (!is_array($documents) || !array_is_list($documents)) {
            throw new OperationFailed(message: self::INVALID_HITS);
        }

        $hits = [];

        foreach ($documents as $document) {
            if (!is_array($document)) {
                throw new OperationFailed(message: 'Invalid OpenSearch search hit.');
            }

            $hits[] = $this->hit->build(payload: $document);
        }

        return $hits;
    }
}
