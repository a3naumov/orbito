# Kafka Queue Adapter

## Purpose

`orbito/core-kafka-queue-adapter` supplies the Kafka driver for Laravel queues.

## Capabilities

- Publish queue jobs and acknowledge records after processing.
- Preserve Laravel attempts, timeouts, and backoff. Terminal failures go to `<topic>.failed`.

## Setup

1. Install `orbito/core-kafka-queue-adapter` with Composer and enable `ext-rdkafka`. Laravel discovers the provider and registers `queue.connections.kafka`.
2. Set `KAFKA_BROKERS`, `KAFKA_CONSUMER_GROUP`, and `KAFKA_TOPIC_PREFIX` as needed. Orbito's backend sets `QUEUE_CONNECTION` and `QUEUE_OUTBOX_CONNECTION` to `kafka` and uses Kafka's failure topics for failed jobs.
3. The Kafka container provisions topics from [docker/kafka/topics.conf](../../../../../docker/kafka/topics.conf) when started by Docker Compose. Set `KAFKA_TOPIC_PREFIX` in the project-root `.env` to share the prefix with the backend. For an external Kafka broker, provision the topics from that file with the configured prefix before starting the backend.

## Usage

Consume jobs with `php bin/artisan queue:work kafka --queue=search-index,default`. Use Kafka CLI to inspect consumer lag and failed records. Supervisor runs the worker and outbox publisher in Orbito's backend container. [Shared Queue](../../shared/queue/README.md)

For integration tests, provision isolated topics and set `TEST_KAFKA_BROKERS` and `TEST_KAFKA_TOPIC_PREFIX` before running PHPUnit.
