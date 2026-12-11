<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Laravel\Index;

use Illuminate\Cache\Lock;
use Illuminate\Cache\NoLock;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Cache\LockProvider;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Reindex\IndexReindexLock;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;

final readonly class LaravelIndexReindexLock implements IndexReindexLock
{
    private const int LEASE_SECONDS = 300;

    public function __construct(
        private Factory $cache,
    ) {
    }

    /**
     * @param \Closure(\Closure(): void): void $operation
     *
     * @throws \Throwable
     */
    public function run(string $alias, \Closure $operation): void
    {
        $store = $this->cache->store()->getStore();

        if (!$store instanceof LockProvider) {
            throw new OperationFailed(message: 'The configured cache store does not support reindex locks.');
        }

        $lock = $store->lock('opensearch:reindex:'.hash('sha256', $alias), self::LEASE_SECONDS);

        if (!$lock instanceof Lock || $lock instanceof NoLock) {
            throw new OperationFailed(message: 'The configured cache store does not support renewable reindex locks.');
        }

        if (true !== $lock->get()) {
            throw new OperationFailed(message: 'Reindexing is already in progress for OpenSearch alias '.$alias.'.');
        }

        $failure = null;

        try {
            $operation(static function () use ($lock, $alias): void {
                if (!$lock->refresh()) {
                    throw new OperationFailed(message: 'Lost the reindex lock for OpenSearch alias '.$alias.'.');
                }
            });
        } catch (\Throwable $exception) {
            $failure = $exception;
        } finally {
            try {
                if (!$lock->release()) {
                    throw new OperationFailed(message: 'Lost the reindex lock for OpenSearch alias '.$alias.'.');
                }
            } catch (\Throwable $exception) {
                $failure ??= $exception;
            }
        }

        if (null !== $failure) {
            throw $failure;
        }
    }
}
