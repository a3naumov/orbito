---
name: orbito-backend-architecture
description: "Design, implement, or review modules in Orbito's Symfony REST API. Use for module and subdomain ownership, DDD aggregates, inbound and outbound ports, adapters, commands and queries, exception handling, test placement, and cross-module or workspace boundaries."
---

# Orbito Backend Architecture

Orbito is a task tracker with a REST-only backend. Keep one Symfony application
and organize it as a modular monolith. Each module owns its business rules,
data, and public contracts.

## Choose the owner

Start with the business rule that changes. Find the module and subdomain
responsible for it. Check their existing entry points, contracts, and tests
before adding code.

Use `App\{Scope}\{Module}\{Layer}\{Subdomain}\...` under
`src/backend/src/{Scope}/{Module}/{Layer}/{Subdomain}/`. A scope groups
modules and has no layers of its own.

| Scope | Module examples | Responsibility |
| --- | --- | --- |
| `Core` | `Workspace`, `Project`, `Task`, `Board` | Workspaces and task tracking |
| `Shared` | `Identifier`, `Identity`, `Communication`, `Health`, `ErrorHandling` | Reusable capabilities and application health |

These examples describe intended ownership. Check which modules exist.
Keep UUID generation in `Shared\Identifier`, accounts and authentication in
`Shared\Identity`, and notification delivery in `Shared\Communication`.
`Core\Workspace` owns membership and roles. A user can have different roles
in different workspaces. Keep `Core\Project` and `Core\Task` separate modules.

## Apply hexagonal architecture within each module

In both `Core` and `Shared`, place the subdomain immediately after the layer.
Use the same subdomain name in every layer that implements the feature.
Keep this segment even when the module has a single subdomain with the same
name. Create only the layers and directories the feature needs.

For example, `Core/Project/Domain/Project/ValueObject/ProjectName.php`
belongs to the `Project` subdomain. Its use cases go under
`Core/Project/Application/Project/`. If the module gains a `Membership`
subdomain, place its domain code under `Core/Project/Domain/Membership/`.

Review source dependencies separately from the runtime call sequence.

| Layer | May import from other layers | Responsibilities |
| --- | --- | --- |
| Domain | None | Validate value objects, enforce invariants through aggregate operations and record domain events. Keep Symfony, Doctrine and HTTP out. |
| Application | Domain | Coordinate use cases, authorization, ports and transaction boundaries. Return DTOs or results. |
| Infrastructure | Application, Domain | Implement outbound ports and map between domain objects and persistence or external representations. |
| Presentation | Application | Validate HTTP input, call use cases and map their outcomes to REST responses. |

Use Symfony's PHP configuration as the composition root. Wire concrete
adapters there when autowiring needs help. Keep the container out of the core.

Place `final readonly` API controllers under
`Presentation/{Subdomain}/Http/Api/Controller/`.
`Shared/Health/Presentation/Health/` serves `GET /api/healthz` with an empty
204 response. `Shared/ErrorHandling/Presentation/Error/` renders API errors.
Both features currently need only the Presentation layer.

## Choose the port direction

Classify a port from the perspective of the application core. Use singular
directory names as in `Controller` and `ValueObject`. Put explicit port
interfaces under `Port/In/` or `Port/Out/` within the owning subdomain.

| Who needs the contract? | Example relative to the module | Implementation |
| --- | --- | --- |
| An HTTP controller or another caller invokes a use case | `Application/Project/Port/In/CreateProjectUseCase.php` | `Application/Project/Command/CreateProject/CreateProjectHandler.php` |
| A query needs a read model | `Application/Project/Port/Out/ProjectReadRepository.php` | An Infrastructure adapter returning application DTOs |
| The domain needs to load and save aggregates | `Domain/Project/Port/Out/ProjectRepository.php` | `Infrastructure/Project/Persistence/Doctrine/Repository/DoctrineProjectRepository.php` |
| A use case needs a UUID | `Application/Uuid/Port/Out/UuidGenerator.php` in `Shared/Identifier` | `Infrastructure/Uuid/UuidGenerator/SymfonyUuidGenerator.php` in the same module |

Define each contract once in the inner layer that owns it. A handler's
public method can serve as the inbound port when a separate interface adds
no value. Create each direction only when there is a caller for it.

## Group Infrastructure by responsibility

Group outbound adapters by technical responsibility under
`Infrastructure/{Subdomain}/`. Keep adapter classes out of the subdomain
root. Reuse an existing group when it fits. A group can serve several
ports. Use the port name only when it clearly describes the responsibility,
as `UuidGenerator/` does for UUID generation. Keep `Port/In` and `Port/Out`
on contract paths and omit generic `Adapter/Out/` directories.

Keep repositories with the persistence technology they use. For Doctrine,
place them in `Infrastructure/{Subdomain}/Persistence/Doctrine/Repository/`
alongside the `Mapper/` and `Model/` directories. This applies to both raw
SQL through DBAL and ORM implementations. Keep `DoctrineProjectRepository`
in this group even though its port is named `ProjectRepository`.

Mirror the full implementation path under the test type. For example,
the UUID generator's integration test belongs in
`tests/Integration/Shared/Identifier/Infrastructure/Uuid/UuidGenerator/SymfonyUuidGeneratorTest.php`.
Match PHP namespaces and imports to the new paths when moving classes.

Treat `UuidGenerator::generate(): UuidV7` and the immutable
`Domain/Uuid/ValueObject/UuidV7` as explicitly shared types. The adapter
converts the library value to Orbito's UUID type. Keep validation in
`UuidV7` and generation outside the value object. Let `ProjectId` and
`TaskId` wrap `UuidV7` in their own domains so the two IDs remain distinct.
Use a deterministic generator in unit tests. UUID generation alone needs
no inbound use case.

## Implement a use case

Group a command and its handler under
`Application/{Subdomain}/Command/{Action}/`. Group a query and its handler
under `Application/{Subdomain}/Query/{Action}/`. Start with the side the
feature needs. Both sides can use the same PostgreSQL database.

- For a write, pass a command containing application data. Resolve access
  and prerequisites, call the aggregate's business operation and persist
  through its repository. Give the application handler responsibility for
  the transaction boundary. Keep related writes in the same transaction.
- For a read, a query handler may request a DTO directly through a read
  port. Apply the same workspace and access constraints as on writes.
- Map Doctrine models to aggregates in Infrastructure. Restore persisted
  state without replaying creation events. Keep ORM types, HTTP requests
  and domain aggregates out of the public use case inputs and results.

## Handle failures at each boundary

When a subdomain gains its first domain exception, define an abstract class
`Abstract{Subdomain}Exception` in `Domain/{Subdomain}/Exception/`.
Extend PHP's `\Exception` directly. Each subdomain owns its own base class,
even when several subdomains belong to the same module.

For each business rule violation, throw a concrete exception from the
same directory. Extend the local base class and name the exception after
the failed rule. For example, `ProjectNameCannotBeBlank` extends
`AbstractProjectException`. In `Shared/Identifier`, `InvalidUuidV7` extends
`AbstractUuidException`.

Translate expected domain failures into application errors or results at
the use case boundary. Keep HTTP status codes in Presentation. Controllers
handle expected outcomes and return responses without throwing or importing
domain exceptions. Follow the existing Problem Details format. Leave
unexpected failures to the configured error handler and keep internals
out of responses.

In every layer under `src/`, document each checked exception that can escape
a function or method, including exceptions propagated by callees. Use the
specific type, as in `@throws ProjectNameCannotBeBlank` on
`ProjectName::__construct()`. Omit exceptions handled locally. Place the
PHPDoc above any method attributes such as `#[Route]`.
PHPStan checks for missing declarations through
`exceptions.check.missingCheckedExceptionInThrows` in `phpstan.neon.dist`.
Keep the existing PHPStan exclusion scoped to missing `InvalidArgumentException`
declarations in HTTP controllers. Avoid blanket suppressions and routine
`@throws void` annotations.

## Group tests by type

Under `src/backend/tests/`, choose the test type first, then mirror the
module path from `src/backend/src/`. Use the namespace
`App\Tests\{Type}\{Scope}\{Module}\{Layer}\{Subdomain}\...`.

- `Unit` tests exercise a rule or use case in isolation.
- `Integration` tests exercise components together, such as a repository
  with Doctrine and PostgreSQL.
- `Functional` tests exercise the REST API through HTTP requests with
  Symfony's `WebTestCase`.
- For architecture tests, check actual class dependencies against the layer
  rules and public module contracts. Include cycles between modules.

For example, put the health check test in
`tests/Functional/Shared/Health/Presentation/Health/Http/Api/Controller/HealthControllerTest.php`.
Test the blank name rule in
`tests/Unit/Core/Project/Domain/Project/ValueObject/ProjectNameTest.php`
and assert that it throws `ProjectNameCannotBeBlank`. These paths are relative
to `src/backend/`. Keep `tests/bootstrap.php` at the test root. Follow the
existing PHPUnit attributes, using `#[Test]`, `#[TestWith]` for example
cases and `#[CoversClass]` for focused unit tests.

## Communicate across modules

Pass IDs and contract data across boundaries, even within a scope. A
business module exposes its public application API to synchronous callers.
When the consumer needs isolation, define its own outbound port and implement
an Infrastructure adapter that calls the provider's inbound API. For example,
Task can check a project through a local `ProjectLookup` port. Keep repositories,
ORM associations and writes private to their owner. Check for dependency
cycles. Share only deliberately public common types such as `UuidV7`.

Keep domain events internal. When another module can react independently,
translate a domain fact into an application integration event. If reliable
delivery is required, persist an outbox record in the business transaction.

For example, when assigning a task, resolve the task in its workspace.
Use Workspace's public contract to check the actor's permissions and the
assignee's membership in that same workspace. Task owns the assignment
decision. If notifications are required, Communication can react to a
successful assignment.

## Check integration

Paths below are relative to `src/backend/`.

- `composer.json` maps `App\` to `src/`. Check `config/services.php` and
  `config/routes.php` before registering services or routes manually.
  Service discovery excludes each module's `Domain/` directory.
- Keep Doctrine models and mappers under `Infrastructure/{Subdomain}/Persistence/`.
  Check `config/packages/doctrine.php` and verify mapping discovery when
  adding a persistence model.
- All modules share one migration history. Use `App\Migrations` in
  `src/Migrations/` as configured in `config/packages/doctrine_migrations.php`.
- Test the affected rule and its observable API behavior. For workspace
  access changes, include a case where the actor has permission only in
  another workspace. Run `composer check` in the backend container for
  implementation changes.
