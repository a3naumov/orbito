<?php

declare(strict_types=1);

namespace Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Kafka;

use Illuminate\Config\Repository;
use Orbito\Shared\Queue\Domain\Queue\Exception\QueueTransportFailed;
use RdKafka\Conf;
use RdKafka\KafkaConsumer;
use RdKafka\Message;
use RdKafka\Producer;

final class KafkaBroker
{
    private ?Producer $producer = null;
    private ?int $deliveryError = null;

    public function __construct(
        private readonly Repository $config,
    ) {
    }

    /**
     * @throws QueueTransportFailed
     */
    public function publish(string $queue, string $body, ?string $key): void
    {
        try {
            $producer = $this->producer ??= $this->createProducer();
            $this->deliveryError = null;
            $producer->newTopic($this->topic($queue))->produce(\RD_KAFKA_PARTITION_UA, 0, $body, $key);
            $flush = $producer->flush(5_000);

            if (\RD_KAFKA_RESP_ERR_NO_ERROR === $flush && $this->wasAcknowledged()) {
                return;
            }
        } catch (\Exception $exception) {
            $this->producer = null;

            throw new QueueTransportFailed('Could not send a Kafka message for '.$queue.'.', previous: $exception);
        }

        $this->producer = null;

        throw new QueueTransportFailed('Kafka did not acknowledge publication for '.$queue.'.');
    }

    private function wasAcknowledged(): bool
    {
        return \RD_KAFKA_RESP_ERR_NO_ERROR === $this->deliveryError;
    }

    /**
     * @throws QueueTransportFailed
     */
    public function subscribe(string $queue): KafkaConsumer
    {
        try {
            $config = $this->configuration();
            $config->set('group.id', $this->config->string('queue.connections.kafka.consumer_group').'.'.$queue);
            $config->set('auto.offset.reset', 'earliest');
            $config->set('enable.auto.commit', 'false');
            $config->set('enable.auto.offset.store', 'false');
            $consumer = new KafkaConsumer($config);
            $consumer->subscribe([$this->topic($queue)]);

            return $consumer;
        } catch (\Exception $exception) {
            throw new QueueTransportFailed('Could not subscribe to Kafka for '.$queue.'.', previous: $exception);
        }
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function configuration(): Conf
    {
        $config = new Conf();
        $config->set('bootstrap.servers', $this->config->string('queue.connections.kafka.brokers'));
        $config->set('allow.auto.create.topics', 'false');

        return $config;
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function createProducer(): Producer
    {
        $config = $this->configuration();
        $config->set('enable.idempotence', 'true');
        $config->set('acks', 'all');
        $config->set('message.timeout.ms', '4000');
        $config->setDrMsgCb(function (Producer $producer, Message $message): void {
            $this->deliveryError = $message->err;
        });

        return new Producer($config);
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function topic(string $queue): string
    {
        return $this->config->string('queue.connections.kafka.topic_prefix').$queue;
    }
}
