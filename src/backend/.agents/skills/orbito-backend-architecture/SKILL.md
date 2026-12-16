---
name: orbito-backend-architecture
description: "Design, implement, or review modules in Orbito's Symfony REST API. Use when deciding feature ownership, placing controllers and tests, defining hexagonal layers and cross-module contracts, or enforcing workspace boundaries."
---

# Orbito Backend Architecture

Orbito is a task tracker with a REST-only backend. Keep one Symfony application
and organize it as a modular monolith. Each module owns its business rules,
data, and public contracts.

## Choose the owner

Start with the business rule that changes. Find the module responsible for it
and check its existing entry points, contracts, and tests before adding code.

Use `App\{Scope}\{Module}\{Layer}` under `src/backend/src/{Scope}/{Module}/{Layer}/`.
The scope follows `App` directly. A scope groups modules and has no layers of
its own. Create only the directories needed by the feature.

| Scope | Module examples | Responsibility |
| --- | --- | --- |
| `Core` | `Workspace`, `Project`, `Task`, `Board` | Workspaces and task tracking |
| `Shared` | `Identity`, `Communication`, `Health` | Shared capabilities and application health |

These examples describe intended ownership. Check which modules exist.
Keep user accounts and authentication in `Shared\Identity`. Keep membership
and roles in `Core\Workspace`. A user can have different roles in different
workspaces. Keep notification delivery in `Shared\Communication`.

## Apply hexagonal architecture within each module

Point dependencies inward. Presentation calls Application, Application uses
Domain, and Infrastructure implements the ports defined by the inner layers.

- **Domain** owns entities, value objects, invariants, and domain events.
  Keep it independent of Symfony, Doctrine, and transport formats.
- **Application** coordinates use cases. Expose an inbound port through a
  use case's public API. Keep HTTP and persistence types out of its inputs
  and results.
- **Infrastructure** implements ports for Doctrine, Redis, and external
  services. Keep persistence mapping and framework wiring here or in Symfony
  configuration.
- **Presentation** adapts REST requests to use cases and maps results and
  errors to HTTP responses. Keep business decisions in the inner layers.

Place HTTP controllers in the owning module's `Presentation/Http/Controller/`
directory. For example, `App\Shared\Health\Presentation\Http\Controller\HealthController`
serves `GET /healthz`. It returns an empty 204 response and needs only the
Presentation layer.

## Group tests by type

Under `src/backend/tests/`, choose the test type first, then mirror the
module path from `src/backend/src/`. Use the namespace
`App\Tests\{Type}\{Scope}\{Module}\{Layer}\...`.

- `Unit` tests exercise a rule or use case in isolation.
- `Integration` tests exercise components together, such as a repository
  with Doctrine and PostgreSQL.
- `Functional` tests exercise the REST API through HTTP requests with
  Symfony's `WebTestCase`.

For example, the health check test belongs in
`tests/Functional/Shared/Health/Presentation/Http/Controller/HealthControllerTest.php`
relative to `src/backend/`. Keep `tests/bootstrap.php` at the test root.

## Communicate across modules

Use an owning module's public contract for an immediate answer. Publish an
event when another module can react independently. Pass identifiers and
contract data across the boundary. Keep repository access, ORM associations,
and writes inside the module that owns the data. Apply the same rules to
dependencies within a single scope.

For example, when assigning a task, resolve the task in its workspace.
Use Workspace's public contract to check the actor's permissions and the
assignee's membership in that same workspace. Task owns the assignment
decision. If notifications are required, Communication can react to a
successful assignment.

## Check integration

Paths below are relative to `src/backend/`. Follow `AGENTS.md` for local
Symfony conventions. Check the relevant configuration before changing it.

- `composer.json` maps `App\` to `src/`. Check `config/services.php` and
  `config/routes.php` before registering services or routes manually.
  Service discovery excludes each module's `Domain/` directory.
- Keep Doctrine persistence models in the owning module's `Infrastructure/`
  layer. Doctrine discovers entities with ORM attributes during Symfony's
  class scan. Check `config/packages/doctrine.php` before adding explicit
  mappings.
- All modules share one migration history. Use `App\Migrations` in
  `src/Migrations/` as configured in `config/packages/doctrine_migrations.php`.
- Test the affected rule and its observable API behavior. For workspace
  access changes, include a case where the actor has permission only in
  another workspace. Run `composer check` in the backend container for
  implementation changes.
