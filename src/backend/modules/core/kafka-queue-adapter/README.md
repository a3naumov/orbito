# Kafka Queue Adapter

## Purpose

`orbito/core-kafka-queue-adapter` supplies the Kafka driver for Laravel queues.

## Capabilities

- Publish queue jobs and acknowledge records after processing.
- Preserve Laravel attempts, timeouts, and backoff. Terminal failures go to `<topic>.failed`.
- Provision topics for the configured queues and their failed records.

## Setup

1. Install `orbito/core-kafka-queue-adapter` with Composer and enable `ext-rdkafka`. Laravel discovers the provider and registers `queue.connections.kafka`.
2. Set `KAFKA_BROKERS`, `KAFKA_CONSUMER_GROUP`, and `KAFKA_TOPIC_PREFIX` as needed. Orbito's backend sets `QUEUE_CONNECTION` and `QUEUE_OUTBOX_CONNECTION` to `kafka` and uses Kafka's failure topics for failed jobs.
3. Run `php bin/artisan queue:provision-kafka --wait` with `rpk` available. It creates missing topics with one partition per topic. The broker identity needs topic creation permissions.

## Usage

Consume jobs with `php bin/artisan queue:work kafka --queue=search-index,default`. Use Kafka CLI to inspect consumer lag and failed records. Orbito's backend image provisions topics on startup and Supervisor runs the worker and outbox publisher. [Shared Queue](../../shared/queue/README.md)

For integration tests, provision isolated topics and set `TEST_KAFKA_BROKERS` and `TEST_KAFKA_TOPIC_PREFIX` before running PHPUnit.
