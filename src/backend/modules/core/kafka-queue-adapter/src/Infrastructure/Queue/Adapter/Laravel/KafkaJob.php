<?php

declare(strict_types=1);

namespace Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Laravel;

use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\Job as JobContract;
use Illuminate\Queue\Jobs\Job;
use Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Kafka\KafkaSubscription;
use Orbito\Shared\Queue\Domain\Queue\Exception\QueueTransportFailed;
use RdKafka\Message;

final class KafkaJob extends Job implements JobContract
{
    private string $failure = 'The job failed.';

    public function __construct(
        Container $container,
        private readonly KafkaQueue $transport,
        private readonly KafkaSubscription $subscription,
        private readonly Message $message,
        string $queue,
        private readonly string $body,
        private readonly int $attempt,
    ) {
        $this->container = $container;
        $this->connectionName = $transport->getConnectionName();
        $this->queue = $queue;
    }

    public function getJobId(): string
    {
        return $this->message->partition.':'.$this->message->offset;
    }

    public function getRawBody(): string
    {
        return $this->body;
    }

    public function attempts(): int
    {
        return $this->attempt;
    }

    /**
     * @throws QueueTransportFailed
     */
    public function delete(): void
    {
        if ($this->isDeleted()) {
            return;
        }

        if ($this->hasFailed()) {
            $this->transport->deadLetter(queue: $this->queue, message: $this->message, reason: $this->failure);
        }

        $this->subscription->acknowledge(message: $this->message);
        parent::delete();
    }

    /**
     * @throws QueueTransportFailed
     */
    public function release($delay = 0): void
    {
        $this->transport->publish(queue: $this->queue, payload: $this->body, attempt: $this->attempt + 1, delay: $delay, key: $this->message->key);
        $this->subscription->acknowledge(message: $this->message);
        parent::release($delay);
    }

    public function fail($e = null): void
    {
        $this->failure = $e?->getMessage() ?? $this->failure;
        parent::fail($e);
    }
}
