<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Hits\HitsBuilder;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\Hits\Hit;

final readonly class HitBuilder
{
    private const string INVALID_HIT = 'Invalid OpenSearch search hit.';

    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws OperationFailed
     */
    public function build(array $payload): Hit
    {
        return new Hit(
            id: $this->readIdentifier(payload: $payload, field: '_id'),
            index: $this->readIdentifier(payload: $payload, field: '_index'),
            score: $this->readScore(payload: $payload),
            sort: $this->readSort(payload: $payload),
        );
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws OperationFailed
     */
    private function readIdentifier(array $payload, string $field): string
    {
        $identifier = $payload[$field] ?? null;

        if (!is_string($identifier) || '' === trim($identifier)) {
            throw new OperationFailed(message: self::INVALID_HIT);
        }

        return $identifier;
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws OperationFailed
     */
    private function readScore(array $payload): ?float
    {
        $score = $payload['_score'] ?? null;

        if (null !== $score && !is_int($score) && !is_float($score)) {
            throw new OperationFailed(message: self::INVALID_HIT);
        }

        return null === $score ? null : (float) $score;
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return list<scalar|null>
     *
     * @throws OperationFailed
     */
    private function readSort(array $payload): array
    {
        $sort = $payload['sort'] ?? [];

        if (!is_array($sort) || !array_is_list($sort)) {
            throw new OperationFailed(message: self::INVALID_HIT);
        }

        foreach ($sort as $value) {
            if (null !== $value && !is_scalar($value)) {
                throw new OperationFailed(message: 'Invalid OpenSearch hit sort value.');
            }
        }

        return $sort;
    }
}
