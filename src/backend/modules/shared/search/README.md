# Search

## Purpose

`orbito/shared-search` routes search requests, reindex commands, and queued synchronization to the registered resource type.

## Capabilities

- Accept `QUERY /api/search` with `type`, search text `q`, optional pagination, and optional sorting.
- Register a resource once for query validation, search, and asynchronous synchronization.
- Queue existing IDs in transactional batches with `search:reindex <type>`.

## Setup

1. Install `orbito/shared-search` in the backend Composer project. Laravel discovers its service provider automatically.
2. Install an integration that registers a resource and configures its search backend. [Projects example](../../integration/project/README.md)
3. Start the queue publisher and a worker listening to `search-index`. [Queue setup](../queue/README.md#setup)

## Usage

Register a factory returning a `SearchResource` under a unique type. The resource returns a page of result arrays, exposes its sort and pagination limits, and implements preparation, cursor paging, and synchronization for indexing.

```php
$resources->register(type: 'projects', factory: $createProjectSearchResource);
```

Call `SearchIndexScheduler::schedule()` with the registered type and record ID inside the transaction that changes the record. The worker receives the type and ID and asks the resource to synchronize current data. Run `php bin/artisan search:reindex projects` to queue existing projects again. The reported count is the number of queued jobs.

Inspect unpublished jobs with `SELECT queue, count(*), min(available_at) FROM queue_outbox GROUP BY queue`. Use the configured queue driver's tools to inspect published jobs and failures. [Queue tools](../queue/README.md#usage)
