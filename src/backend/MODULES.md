# Backend modules

## AI

- Use the DDD conventions for module boundaries, layers, domain contracts, and use cases. [$modular-backend](.agents/skills/modular-backend/SKILL.md)
- Use the Laravel package conventions for service providers, routes, migrations, and Composer integration. [$laravel-modules](.agents/skills/laravel-modules/SKILL.md)
- Follow the backend PHP conventions for class modifiers, constructors, named arguments, and PHPDoc. [$backend-code-style](.agents/skills/backend-code-style/SKILL.md)
- Use the standard template when writing or updating a module README. [$module-readme](.agents/skills/module-readme/SKILL.md)

## Module boundaries

`modules/core/` contains business features and technology adapters for shared contracts. Core modules depend exclusively on Shared within the backend.

`modules/shared/` contains reusable contracts, adapters, and framework integration. Shared modules are independent of core modules.

`modules/integration/` connects Core modules through ports and adapters. Each Integration package uses the name of its Core module and can consume public ports from other Integration packages.

## Core

| Module | Version | When to use |
| --- | --- | --- |
| [orbito/core-auth](modules/core/auth/README.md) | 0.1.0 | Authenticate users with access tokens and refresh cookies. |
| [orbito/core-kafka-queue-adapter](modules/core/kafka-queue-adapter/README.md) | 0.1.0 | Use Kafka as the Laravel queue transport. |
| [orbito/core-opensearch-search-adapter](modules/core/opensearch-search-adapter/README.md) | 0.1.0 | Define, query, and synchronize OpenSearch resources. |
| [orbito/core-project](modules/core/project/README.md) | 0.1.0 | Manage projects through the Project CRUD API. |
| [orbito/core-task](modules/core/task/README.md) | 0.1.0 | Create, list, read, update, and delete tasks through the Task API. |
| [orbito/core-user](modules/core/user/README.md) | 0.1.0 | Register users, manage password hashes, and read the current user's UUID and email. |

## Shared

| Module | Version | When to use |
| --- | --- | --- |
| [orbito/shared-api-documentation](modules/shared/api-documentation/README.md) | 0.1.0 | Browse the local API reference or generate the OpenAPI specification. |
| [orbito/shared-api-kit](modules/shared/api-kit/README.md) | 0.1.0 | Return Laravel API errors in a consistent JSON format. |
| [orbito/shared-identity](modules/shared/identity/README.md) | 0.1.0 | Work with UUID value objects and generate UUIDv7 identifiers. |
| [orbito/shared-module-kit](modules/shared/module-kit/README.md) | 0.1.0 | Register module routes and migrations through a common Laravel service provider. |
| [orbito/shared-queue](modules/shared/queue/README.md) | 0.1.0 | Dispatch application messages through Laravel queues with a transactional PostgreSQL outbox. |
| [orbito/shared-search](modules/shared/search/README.md) | 0.1.0 | Route search requests and queued synchronization by resource type. |

## Integration

| Module | Version | When to use |
| --- | --- | --- |
| [orbito/integration-auth](modules/integration/auth/README.md) | 0.1.0 | Verify credentials and supply User with the authenticated JWT identity. |
| [orbito/integration-project](modules/integration/project/README.md) | 0.1.0 | Look up active projects, assign new projects to the authenticated user and register Projects search. |
| [orbito/integration-task](modules/integration/task/README.md) | 0.1.0 | Assign tasks to active projects through the Task API. |
| [orbito/integration-user](modules/integration/user/README.md) | 0.1.0 | Look up active users and the current user, and verify credentials. |
