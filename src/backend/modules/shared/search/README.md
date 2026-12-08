# Search

## Purpose

`orbito/shared-search` defines a common HTTP entry point for searching resources across the application.

## Capabilities

- Accept authenticated `QUERY /api/search/{resource}` requests with a JSON object for search text, pagination, and sorting.
- Return HTTP 501 with `search_not_implemented` after validating the request. Resource registration and search execution are planned for a later release.

## Setup

1. Install `orbito/shared-search` from the backend Composer project. Laravel discovers its service provider automatically.

## Usage

Send a JSON body to the endpoint for the resource `projects`.

```sh
curl --request QUERY "$ORBITO_URL/api/search/projects" \
    --header "Authorization: Bearer $ORBITO_TOKEN" \
    --json '{"query":"atlas","page":1,"per_page":20,"sort":"name,-key"}'
```

All four fields are optional, so `{}` is a valid request body. `query` and `sort` must be non-empty strings when supplied. Pagination uses the API Kit defaults of page `1` and `20` items per page, with a maximum of `100` items per page. [API Kit pagination](../api-kit/README.md#usage)
