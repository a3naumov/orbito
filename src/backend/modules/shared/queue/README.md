# Queue

## Purpose

`orbito/shared-queue` gives application modules a message bus backed by Laravel Queue and a PostgreSQL transactional outbox.

## Capabilities

- Publish data-only `QueueMessage` objects with `QueueBus`. Modules declare typed handlers and delivery settings with `#[AsQueueMessageHandler]`.
- Deliver application messages through Laravel's `queue:work`, job attempts, timeouts, and backoff.
- Use `outbox` to save serialized jobs on the default PostgreSQL connection. `queue:publish-outbox` sends committed entries to a configured Laravel queue connection and retries delivery on transport failures.

## Setup

1. Install `orbito/shared-queue` with Composer. Laravel discovers the provider and registers the `outbox` connection.
2. Configure a queue connection that accepts and acknowledges raw job payloads. Set `QUEUE_OUTBOX_CONNECTION` to select it for outbox publication. The publisher uses Laravel's default connection when this setting is absent. [Kafka adapter used by Orbito](../../core/kafka-queue-adapter/README.md)
3. Run `php bin/artisan migrate`, then start `php bin/artisan queue:publish-outbox` and a Laravel worker for the chosen connection.

## Usage

Inject `QueueBus` into Application and dispatch a `QueueMessage` inside the transaction on the default PostgreSQL connection. The outbox writes the message in the caller's transaction, and the relay can see it after commit.

```php
$queue->dispatch(message: new IndexSearchDocumentMessage(resource: 'projects', id: $projectId));
```

Give each message one handler with a public `handle()` method that takes the concrete message class and returns `void`. Set the queue, attempts, timeout, and backoff with `#[AsQueueMessageHandler]`. In the module's provider, call `QueueMessageHandlers::discover()` with the Application directory and its PSR-4 namespace. It discovers annotated classes in `*Handler.php` files recursively. [Search handler](../search/src/Application/Indexing/UseCase/IndexSearchDocument/IndexSearchDocumentHandler.php) · [Search service provider](../search/src/Infrastructure/Adapter/Laravel/Provider/SearchServiceProvider.php)

Keep message handlers idempotent because producer or worker interruptions can cause redelivery. Restrict write access to the queue backend because workers deserialize Laravel jobs. Inspect unpublished entries in the PostgreSQL `queue_outbox` table. Use `docker compose exec backend supervisorctl status` to inspect Orbito's supervised processes and `docker compose logs backend` for delivery errors.
