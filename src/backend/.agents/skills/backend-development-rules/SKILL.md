---
name: backend-development-rules
description: Apply mandatory rules when developing or reviewing the Orbito backend service. Covers action-named Application use cases, controller exception handling, line-specific PHPStan suppressions, and Scramble documentation attributes.
---

# Backend Development Rules

Read this skill for every backend development or review task and enforce the applicable rules in the code you touch.

## Application Use Cases

- Give each use case a PascalCase action name that starts with a verb, such as `PerformSearch`, `GetProject`, `CreateProject`, `UpdateProject`, or `DeleteProject`.
- Place the use case in `Application/<Subdomain>/UseCase/<Action>/`. Include `<Action>Handler.php` and exactly one input class in the same directory. Use `<Action>Query.php` for read-only operations and `<Action>Command.php` for operations that change state. The file names and class names must share the action name of the directory.
- The handler must accept its own query or command as the input, even when the input is empty or wraps a shared value object.

## HTTP Controllers

- Write explicit Scramble OpenAPI documentation exclusively with PHP attributes. Use `Dedoc\Scramble\Attributes\Response` for response statuses and schemas. Replace legacy Scramble PHPDoc tags such as `@response` with the corresponding attributes when updating that documentation.
- Catch exceptions from the operations a controller performs and return the corresponding HTTP response. Use API Kit's `ApiExceptionResponder` to report and render API exceptions through the configured mappings. Catch any remaining `\Throwable` at the controller boundary and return the responder's response.
- Throw a framework HTTP exception only when Laravel must receive it to render the intended response, such as `NotFoundHttpException` for a framework-rendered 404. If PHPStan reports a diagnostic for that throw, suppress only that diagnostic on the throw line and state why Laravel must handle it. Keep PHPStan enabled elsewhere.

```php
throw new NotFoundHttpException(previous: $exception); // @phpstan-ignore missingType.checkedException (Laravel renders this exception as an HTTP 404 response.)
```
