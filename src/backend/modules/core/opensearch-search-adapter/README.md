# OpenSearch Search Adapter

## Purpose

`orbito/core-opensearch-search-adapter` provides the OpenSearch implementation of the Search module's `SearchEngine` contract.

## Capabilities

- Create indexes from registered field definitions and perform filtered, sorted searches.
- Use conditional writes to protect index entries from delayed deliveries.
- Connect through the official OpenSearch PHP client and support a reverse proxy path prefix.

## Setup

1. Install `orbito/core-opensearch-search-adapter` in the backend with Composer. Laravel discovers the provider and binds `SearchEngine`.
2. Set `OPENSEARCH_URL` for the cluster. It defaults to `http://opensearch:9200` and configures `search.engines.opensearch.url`.

## Usage

Register resource definitions through Shared Search. Run `php bin/artisan search:reindex projects` to create the configured Projects index and queue existing records. [Shared Search](../../shared/search/README.md)
