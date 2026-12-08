# OpenSearch Search Adapter

## Purpose

`orbito/core-opensearch-search-adapter` implements Shared Search resources backed by OpenSearch. It owns index mappings, query construction, and document writes.

## Capabilities

- Create indexes from typed field definitions and map public sort names to indexed fields.
- Apply relevance rules and filters, then load current result records in OpenSearch hit order.
- Use conditional writes and reload the source after a version conflict. Mark a missing record inactive.
- Queue existing records in transactional batches with `search:reindex <type>`.
- Connect through the official OpenSearch PHP client and support a reverse proxy path prefix.

## Setup

1. Install `orbito/core-opensearch-search-adapter` in the backend with Composer. Laravel discovers its service provider automatically.
2. Set `OPENSEARCH_URL` for the cluster. It defaults to `http://opensearch:9200` and configures `search.engines.opensearch.url`.

## Usage

Create one `OpenSearchResourceDefinition` for a resource and register a factory in Shared Search.

```php
$resources->register(
    type: 'projects',
    factory: static fn (): OpenSearchResource => new OpenSearchResource(
        engine: app(SearchEngine::class),
        definition: app(ProjectSearch::class)->definition(),
    ),
);
```

The definition supplies the index schema, criteria, results keyed by ID, document fields, and a cursor-based ID listing. Return `null` from the document loader for missing or inactive records. The adapter manages the `id` and `active` fields.

Run `php bin/artisan search:reindex projects` to create a missing index and enqueue existing project IDs. The reported count is the number of queued jobs. [Projects example](../../integration/project/README.md) · [Shared Search](../../shared/search/README.md)
