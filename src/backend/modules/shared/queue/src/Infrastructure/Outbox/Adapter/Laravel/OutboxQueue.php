<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Infrastructure\Outbox\Adapter\Laravel;

use Orbito\Shared\Queue\Infrastructure\Outbox\Adapter\Laravel\Persistence\OutboxStore;
use Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel\TransportQueue;

final class OutboxQueue extends TransportQueue
{
    public function __construct(
        private readonly OutboxStore $store,
    ) {
    }

    /**
     * @param array<string, mixed> $options
     */
    public function pushRaw($payload, $queue = null, array $options = []): int
    {
        $delay = $options['delay'] ?? 0;

        return $this->store->add(queue: $queue ?? 'default', payload: $payload, delay: is_int($delay) ? $delay : 0);
    }

    /**
     * @throws \BadMethodCallException
     */
    public function pop($queue = null): never
    {
        throw new \BadMethodCallException('Run queue:publish-outbox to publish outbox entries.');
    }

    protected function shouldDispatchAfterCommit($job): bool
    {
        return false;
    }
}
