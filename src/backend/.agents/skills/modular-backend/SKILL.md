---
name: modular-backend
description: Design backend modules with domain-driven design and compose Core modules through Integration ports and adapters. Use for module scopes, infrastructure layout, dependencies, domain contracts, and command or query use cases.
---

# Modular backend

## Module scopes

Inspect existing module locations and namespace conventions. If the backend has no module layout, put core modules under `modules/core/<module-name>` relative to the application root.

- Core modules in `modules/core/` own business features. Among backend modules, Core packages depend exclusively on Shared. Route cross-Core interactions through Integration.
- Shared modules in `modules/shared/` provide reusable capabilities. Their backend module dependencies are other Shared packages.
- Name each Integration module `modules/integration/<module-name>/` after its corresponding Core module. Integration packages may depend on that Core module, Shared packages, and the public ports of other Integration packages. Keep their Composer dependency graph acyclic.

## Core and Shared module layout

- Use four layers called `Application`, `Domain`, `Infrastructure`, and `Presentation`. Group feature code by subdomain within each layer. Use singular directory names and create only the directories the module needs.
- In `Application/<Subdomain>/UseCase/<UseCase>/`, put a `<UseCase>Handler.php` beside a `<UseCase>Command.php` for a write or a `<UseCase>Query.php` for a read. For example, put `CreateProjectCommand.php` and `CreateProjectHandler.php` in `Application/Project/UseCase/CreateProject/`.
- Put entities and domain repository contracts in `Domain/<Subdomain>/Entity/` and `Domain/<Subdomain>/Repository/`. Keep the domain independent of the framework and persistence library. Application handlers use these contracts to read and persist domain entities.
- Put immutable result DTOs such as `ProjectData` in `Application/<Subdomain>/Data/Model/`. Represent identifiers and domain value objects as scalar fields in DTOs and preserve nullability.
- Put entity-to-DTO mappers in `Application/<Subdomain>/Data/Mapper/`. Call `fromDomain()` in the handler when returning entities as DTOs, including items in lists and pages. For writes, call it after persisting the entity.
- Inject project-owned contracts into Application for technical services such as identifier generation. Place third-party calls for those services in Infrastructure adapters.
- Give each shared module its own exception types for failures it exposes. When a core Application use case calls a shared contract, catch its exceptions and translate them to exceptions owned by the core module. Preserve the original exception as `previous` and document the resulting types in `@throws`.
- Let `Presentation/<Subdomain>/` adapt incoming requests to commands or queries and build responses from use-case results such as DTOs. Keep transport concerns in Presentation and business rules in the domain.

Use the module's requirements to choose its use cases, schema, identifiers, API contract, and authorization.

## Infrastructure layout

- Use `Infrastructure/<Subdomain>/<Technology>/<Responsibility>/` in Core and Shared modules. The technology directory identifies the concrete framework, library, or service, such as `Laravel`, `OpenSearch`, `JwtAuth`, or `Ramsey`. For example, put task persistence in `Infrastructure/Task/Laravel/Persistence/Eloquent/` and OpenSearch clients in `Infrastructure/Search/OpenSearch/Client/`.
- Use the subdomain served by the class, including in single-subdomain modules. When a class works with several technologies, group it by the dependency whose API it adapts. For example, a class that reads OpenSearch settings through Laravel's configuration repository belongs in `Infrastructure/Search/Laravel/Config/`.
- Place module-wide framework setup under `Infrastructure/<Technology>/`, such as `Infrastructure/Laravel/Provider/`. Implement repository contracts in the corresponding persistence directory and map stored records to domain entities at the repository boundary.
- Use this layout for Core and Shared infrastructure. When moving framework providers, follow the package discovery and root resolution checks in [Laravel modules](../laravel-modules/SKILL.md).

## Integration module layout

- Put interface contracts in `src/Port/<Module>/` and implementations in `src/Adapter/<Module>/`. Use one subtree per participant wherever it contributes a port or adapter.
- Implement provider-facing adapters using the corresponding Core module's public application use cases. Consume their DTOs and convert fields to the types required by the Integration port. Keep the provider's persistence details inside its own module.
- When a Core use case needs a capability supplied by another Core module, declare its outbound interface in the consuming Core application layer. Implement that interface in Integration and bind it at the composition root. Translate failures to the consuming Core contract's exception types.

Exercise the requested use cases through their normal entry points. Check that the changed dependencies follow the layer boundaries.
