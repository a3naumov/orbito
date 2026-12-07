# Search

## Purpose

`orbito/shared-search` defines the search engine contract and handles the API search endpoint, index creation and asynchronous indexing for registered resource types.

## Capabilities

- Run `QUERY /api/search` with a search resource in `type` (for example, `projects`), search text `q`, and optional pagination and sorting. Each result uses the selected resource's representation.
- Apply provider-defined text matches and access filters, then fetch the current records from their source in search order.
- Schedule index updates through Queue. Conditional writes protect newer index entries from delayed deliveries.

## Setup

1. Install `orbito/shared-search` in the host Composer project. Laravel discovers its service provider automatically.
2. Install and configure the package that implements `SearchEngine` for the backend. [OpenSearch adapter](../../core/opensearch-search-adapter/README.md)
3. Set up the queue publisher and worker. Run `php bin/artisan search:reindex projects` to create the index and queue existing projects. Wait for the worker to catch up before directing clients to `/api/search`. [Queue setup](../queue/README.md#setup)

## Usage

Implement `SearchResourceProvider<TResult>` for search criteria and results. Return a `SearchResourceCollection` keyed by document ID from `results()` and apply the same access rules when preparing criteria and retrieving results. Implement `SearchIndexingProvider<TResource>` to load the same resource type for indexing and to provide IDs for bulk reindexing. Return `null` from `resource()` for inactive or missing records.

Implement `SearchResource::toIndexResource()` to return the indexed fields and `SearchResourceDataMapper` to convert search results to an application DTO. Use `SearchIndexDefinition` for the shared index schema. Register the definition, providers, and data mapper under a unique identifier in `SearchProviders`. Register the DTO class and a presenter with a matching parameter type under the same identifier in `SearchResourcePresenters`. The presenter converts the DTO to a Laravel JSON resource. Reserve `id` and `active` for Search so it can order results and remove archived records from the search. [Project provider](../../core/project/README.md)

Pass a list of named `KeywordField`, `BooleanField`, and `TextField` objects to `SearchIndex`. Declare each public sort name with a `SearchSortField` that references one of those objects and takes a string or a string-backed enum case as its name. For text fields, also pass the keyword subfield declared on that object. For example, `new SearchSortField(name: 'name', field: $name, subfield: $nameKeyword)` maps the public sort name `name` to the indexed path `name.keyword`.

Call `SearchIndexScheduler::schedule()` for a changed record inside its PostgreSQL transaction. The scheduler dispatches `IndexSearchDocumentMessage` through the shared queue bus. The handler indexes the current state returned by the resource provider. Use `search:reindex <type>` to queue existing records again when rebuilding an index.

Inspect unpublished jobs with `SELECT queue, count(*), min(available_at) FROM queue_outbox GROUP BY queue`. Use the configured queue driver's tools to inspect published jobs and failures. [Queue tools](../queue/README.md#usage)
