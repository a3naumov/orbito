<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel;

use Illuminate\Queue\QueueManager;
use Orbito\Shared\Queue\Application\Queue\Contract\QueueBus;
use Orbito\Shared\Queue\Application\Queue\Contract\QueueMessage;
use Orbito\Shared\Queue\Domain\Queue\Exception\QueueDispatchFailed;
use Orbito\Shared\Queue\Infrastructure\Outbox\Adapter\Laravel\OutboxQueue;

final readonly class LaravelQueueBus implements QueueBus
{
    public function __construct(
        private QueueManager $queues,
        private QueueMessageHandlers $handlers,
    ) {
    }

    public function dispatch(QueueMessage $message): void
    {
        try {
            $options = $this->handlers->optionsFor(message: $message);
            $outbox = $this->queues->connection('outbox');

            if (!$outbox instanceof OutboxQueue) {
                throw new \LogicException('The outbox queue is not configured.');
            }

            $outbox->push(new HandleQueuedMessage(message: $message, options: $options), queue: $options->queue);
        } catch (\Throwable $exception) {
            throw new QueueDispatchFailed('Could not dispatch queue message '.$message::class.'.', previous: $exception);
        }
    }
}
