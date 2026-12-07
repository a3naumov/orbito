<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Application\Queue\Attribute;

#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsQueueMessageHandler
{
    /**
     * @param list<int> $backoff Delays between attempts in seconds
     */
    public function __construct(
        public string $queue = 'default',
        public int $tries = 1,
        public int $timeout = 30,
        public array $backoff = [0],
    ) {
    }
}
