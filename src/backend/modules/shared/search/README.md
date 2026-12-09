# Search

## Purpose

`orbito/shared-search` defines a common HTTP entry point for searching resources across the application.

## Capabilities

- Accept authenticated `QUERY /api/search/{resource}` requests with a JSON object for search text, pagination, and sorting.
- Resolve resource types through `SearchResourceRegistry` and pass the resource and query to `SearchEngine`. Core Project registers `projects` during application boot.
- Return matching IDs in `data` and pagination in `meta` when the engine succeeds. An unknown resource returns HTTP 404 with `not_found`. A search failure returns HTTP 500 with `internal_error`.

## Setup

1. Install `orbito/shared-search` from the backend Composer project. Laravel discovers its service provider automatically.
2. Implement `SearchResource` and register the instance through `SearchResourceRegistry::register()` in the resource module's service provider. Each type can be registered once.

## Usage

Send a JSON body to the endpoint for the resource `projects`.

```sh
curl --request QUERY "$ORBITO_URL/api/search/projects" \
    --header "Authorization: Bearer $ORBITO_TOKEN" \
    --json '{"query":"atlas","page":1,"per_page":20,"sort":"name,-key"}'
```

All four fields are optional, so `{}` is a valid request body. `query` and `sort` must be non-empty strings when supplied. Pagination uses the API Kit defaults of page `1` and `20` items per page, with a maximum of `100` items per page. [API Kit pagination](../api-kit/README.md#usage)

A successful response contains the IDs in engine order and the `current_page`, `per_page`, `total`, and `last_page` metadata fields.
