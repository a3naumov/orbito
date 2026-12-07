<?php

declare(strict_types=1);

namespace Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Kafka;

use Orbito\Shared\Queue\Domain\Queue\Exception\QueueTransportFailed;
use RdKafka\KafkaConsumer;
use RdKafka\Message;

final class KafkaSubscription
{
    private ?KafkaConsumer $consumer = null;
    private ?Message $pending = null;

    public function __construct(
        private readonly KafkaBroker $broker,
        private readonly string $queue,
    ) {
    }

    /**
     * @throws QueueTransportFailed
     */
    public function receive(): ?Message
    {
        if (null !== $this->pending) {
            return $this->pending;
        }

        try {
            $consumer = $this->consumer ??= $this->broker->subscribe(queue: $this->queue);
            $message = $consumer->consume(250);

            if (\RD_KAFKA_RESP_ERR_NO_ERROR === $message->err) {
                return $this->pending = $message;
            }

            if (in_array($message->err, [\RD_KAFKA_RESP_ERR__TIMED_OUT, \RD_KAFKA_RESP_ERR__PARTITION_EOF], true)) {
                return null;
            }

            throw new QueueTransportFailed('Could not read Kafka queue '.$this->queue.': '.$message->errstr());
        } catch (\Exception $exception) {
            $this->consumer = null;

            throw new QueueTransportFailed('Could not poll Kafka queue '.$this->queue.'.', previous: $exception);
        }
    }

    /**
     * @throws QueueTransportFailed
     */
    public function acknowledge(Message $message): void
    {
        try {
            if ($this->pending !== $message || null === $this->consumer) {
                throw new QueueTransportFailed('Kafka message is no longer pending.');
            }

            $this->consumer->commit($message);
            $this->pending = null;
        } catch (\Exception $exception) {
            $this->pending = null;
            $this->consumer = null;

            throw new QueueTransportFailed('Could not commit the Kafka offset.', previous: $exception);
        }
    }
}
