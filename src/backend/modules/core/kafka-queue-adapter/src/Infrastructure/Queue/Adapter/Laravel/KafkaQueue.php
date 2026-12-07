<?php

declare(strict_types=1);

namespace Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Laravel;

use Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Kafka\KafkaBroker;
use Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Kafka\KafkaSubscription;
use Orbito\Shared\Queue\Domain\Queue\Exception\QueueTransportFailed;
use Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel\TransportQueue;
use RdKafka\Message;

final class KafkaQueue extends TransportQueue
{
    /**
     * @var array<string, KafkaSubscription>
     */
    private array $subscriptions = [];

    public function __construct(
        private readonly KafkaBroker $broker,
        bool $dispatchAfterCommit,
    ) {
        $this->dispatchAfterCommit = $dispatchAfterCommit;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @throws QueueTransportFailed
     */
    public function pushRaw($payload, $queue = null, array $options = []): ?string
    {
        $uuid = $this->payloadId($payload);
        $delay = $options['delay'] ?? 0;
        $this->publish(queue: $queue ?? 'default', payload: $payload, attempt: 1, delay: is_int($delay) ? $delay : 0, key: $uuid);

        return $uuid;
    }

    /**
     * @throws QueueTransportFailed
     */
    public function pop($queue = null): ?KafkaJob
    {
        $queue ??= 'default';
        $subscription = $this->subscriptions[$queue] ??= new KafkaSubscription(broker: $this->broker, queue: $queue);
        $message = $subscription->receive();

        if (null === $message) {
            return null;
        }

        $decoded = json_decode($message->payload ?? '', true);

        if (!is_array($decoded)
            || !is_string($payload = $decoded['payload'] ?? null)
            || !is_int($attempt = $decoded['attempt'] ?? null)
            || $attempt < 1
            || !is_int($availableAt = $decoded['available_at'] ?? null)
            || null === $this->payloadId($payload)
        ) {
            $this->deadLetter(queue: $queue, message: $message, reason: 'Invalid Kafka job payload.');
            $subscription->acknowledge(message: $message);

            return null;
        }

        if ($availableAt > time()) {
            return null;
        }

        return new KafkaJob(container: $this->container, transport: $this, subscription: $subscription, message: $message, queue: $queue, body: $payload, attempt: $attempt);
    }

    /**
     * @throws QueueTransportFailed
     */
    public function publish(string $queue, string $payload, int $attempt, int $delay, ?string $key): void
    {
        $this->send(queue: $queue, body: ['payload' => $payload, 'attempt' => $attempt, 'available_at' => time() + max(0, $delay)], key: $key);
    }

    /**
     * @throws QueueTransportFailed
     */
    public function deadLetter(string $queue, Message $message, string $reason): void
    {
        $this->send(queue: $queue.'.failed', body: [
            'record' => $message->payload,
            'partition' => $message->partition,
            'offset' => $message->offset,
            'reason' => $reason,
            'failed_at' => time(),
        ], key: $message->key);
    }

    private function payloadId(string $payload): ?string
    {
        $decoded = json_decode($payload, true);

        return is_array($decoded) && is_string($decoded['job'] ?? null) && is_string($decoded['uuid'] ?? null)
            ? $decoded['uuid']
            : null;
    }

    /**
     * @param array<string, int|string|null> $body
     *
     * @throws QueueTransportFailed
     */
    private function send(string $queue, array $body, ?string $key): void
    {
        try {
            $encoded = json_encode($body, \JSON_THROW_ON_ERROR | \JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (\JsonException $exception) {
            throw new QueueTransportFailed('Could not encode the Kafka record.', previous: $exception);
        }

        $this->broker->publish(queue: $queue, body: $encoded, key: $key);
    }
}
