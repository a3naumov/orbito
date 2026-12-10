<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Shards;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\Shards;

final readonly class ShardsBuilder
{
    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws OperationFailed
     */
    public function build(array $payload): Shards
    {
        return new Shards(
            total: $this->readCount(payload: $payload, field: 'total'),
            successful: $this->readCount(payload: $payload, field: 'successful'),
            skipped: $this->readCount(payload: $payload, field: 'skipped'),
            failed: $this->readCount(payload: $payload, field: 'failed'),
        );
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return non-negative-int
     *
     * @throws OperationFailed
     */
    private function readCount(array $payload, string $field): int
    {
        $count = $payload[$field] ?? null;

        if (!is_int($count) || $count < 0) {
            throw new OperationFailed(message: 'Invalid OpenSearch shard count for '.$field.'.');
        }

        return $count;
    }
}
