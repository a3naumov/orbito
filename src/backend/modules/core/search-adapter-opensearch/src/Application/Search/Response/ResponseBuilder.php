<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Hits\HitsBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder\Shards\ShardsBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response;

final readonly class ResponseBuilder
{
    private const string INVALID_RESPONSE = 'Invalid OpenSearch search response.';

    public function __construct(
        private ShardsBuilder $shards,
        private HitsBuilder $hits,
    ) {
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws OperationFailed
     */
    public function build(array $payload): Response
    {
        $took = $this->readTook(payload: $payload);
        $timedOut = $this->readBoolean(payload: $payload, field: 'timed_out');
        $terminatedEarly = $this->readBoolean(payload: $payload, field: 'terminated_early', default: false);
        $shards = $this->readSection(payload: $payload, field: '_shards');
        $hits = $this->readSection(payload: $payload, field: 'hits');

        return new Response(
            took: $took,
            timedOut: $timedOut,
            terminatedEarly: $terminatedEarly,
            shards: $this->shards->build(payload: $shards),
            hits: $this->hits->build(payload: $hits),
        );
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return non-negative-int
     *
     * @throws OperationFailed
     */
    private function readTook(array $payload): int
    {
        $took = $payload['took'] ?? null;

        if (!is_int($took) || $took < 0) {
            throw new OperationFailed(message: self::INVALID_RESPONSE);
        }

        return $took;
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @throws OperationFailed
     */
    private function readBoolean(array $payload, string $field, ?bool $default = null): bool
    {
        $value = $payload[$field] ?? $default;

        if (!is_bool($value)) {
            throw new OperationFailed(message: self::INVALID_RESPONSE);
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return array<array-key, mixed>
     *
     * @throws OperationFailed
     */
    private function readSection(array $payload, string $field): array
    {
        $section = $payload[$field] ?? null;

        if (!is_array($section)) {
            throw new OperationFailed(message: self::INVALID_RESPONSE);
        }

        return $section;
    }
}
