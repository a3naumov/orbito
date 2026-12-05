# API Kit

## Purpose

`orbito/shared-api-kit` gives API clients consistent JSON formats for errors and paginated lists.

## Capabilities

- Return a machine-readable `error.code` and a public `error.message` with the original HTTP status and protocol headers.
- Return validation messages by field in `error.details`.
- Map module exceptions to explicit client errors through `ApiHttpException`.
- Return `internal_error` with the message `Server Error` for server errors.
- Return paginated data with `current_page`, `per_page`, `total` and `last_page` in `meta`.

## Setup

1. Install the package from the host application's Composer project with `composer require orbito/shared-api-kit`. Laravel discovers the provider automatically.
2. Add `orbito/shared-api-kit` to the Composer requirements of each module that uses `ApiHttpException` or `ApiValidationException`. Define one `ExceptionMapper` per source exception and list the mapper classes in the module provider's `$exceptionMappers` property. [Module Kit registration](../module-kit/README.md#usage)

## Usage

A request missing a required `name` field returns HTTP 422 with messages grouped by field.

```json
{
    "error": {
        "code": "validation_failed",
        "message": "The name field is required.",
        "details": {
            "name": ["The name field is required."]
        }
    }
}
```

For domain validation errors, return `ApiValidationException::withMessages(messages: $messages)` with messages keyed by field. API Kit delegates exception creation to Laravel. For other domain errors, return an `ApiHttpException` with an HTTP status, stable error code, and public message.

Inject `ApiExceptionResponder` into API controllers. Catch errors while running the use case and building the response, then return `$errors->respond(request: $request, exception: $exception)`. The responder uses Laravel's reporting and the registered exception mappings.

Use `PaginationRequest` to read `page` and `per_page` from the query string. They default to `1` and `20`, and `per_page` can be at most `100`. Pass the resulting `PageParameters` to the use case and the returned `Page<T>` to `PageResponseFactory` with a callback that maps each item to its resource. An empty or out-of-range page returns an empty `data` array and the requested page metadata.
