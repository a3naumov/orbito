<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Tests\Fixtures\Messages\Valid;

use Orbito\Shared\Queue\Application\Queue\Attribute\AsQueueMessageHandler;

#[AsQueueMessageHandler(queue: 'default', tries: 2, timeout: 10, backoff: [2])]
final readonly class ProbeMessageHandler
{
    /**
     * @param \ArrayObject<int, string> $received
     */
    public function __construct(
        private \ArrayObject $received,
    ) {
    }

    public function handle(ProbeMessage $message): void
    {
        if ('fail' === $message->value) {
            throw new \RuntimeException('Queue integration test failure.');
        }

        $this->received[] = $message->value;
    }
}
