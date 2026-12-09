# OpenSearch Search Adapter

## Purpose

`orbito/core-search-adapter-opensearch` owns Orbito's dependency on the OpenSearch PHP SDK and supplies the default implementation of the Shared Search engine contract.

## Capabilities

- Install the OpenSearch PHP SDK with the backend and discover `SearchAdapterOpenSearchServiceProvider` automatically.
- Bind `SearchEngine` to `OpensearchSearchEngine`. The current engine throws `SearchFailed` on each search.

## Setup

1. From the backend root, install the package with `composer require orbito/core-search-adapter-opensearch`. The backend already declares this package as a runtime dependency, so `composer install` installs it in existing checkouts.

## Usage

Check which SDK version Composer installed from the backend root.

```sh
composer show opensearch-project/opensearch-php
```

Search execution and connection configuration are planned for a later release. [OpenSearch PHP SDK](https://packagist.org/packages/opensearch-project/opensearch-php)
