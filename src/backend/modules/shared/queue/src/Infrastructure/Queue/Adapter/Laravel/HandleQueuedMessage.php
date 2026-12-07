<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Queue\ShouldQueue;
use Orbito\Shared\Queue\Application\Queue\Attribute\AsQueueMessageHandler;
use Orbito\Shared\Queue\Application\Queue\Contract\QueueMessage;

/**
 * @internal
 */
final readonly class HandleQueuedMessage implements ShouldQueue
{
    public int $tries;
    public int $timeout;

    /**
     * @var list<int>
     */
    public array $backoff;

    public function __construct(
        public QueueMessage $message,
        AsQueueMessageHandler $options,
    ) {
        $this->tries = $options->tries;
        $this->timeout = $options->timeout;
        $this->backoff = $options->backoff;
    }

    public function displayName(): string
    {
        return $this->message::class;
    }

    /**
     * @throws \Throwable
     */
    public function handle(QueueMessageHandlers $handlers, Container $container): void
    {
        $handlers->handle(message: $this->message, container: $container);
    }
}
