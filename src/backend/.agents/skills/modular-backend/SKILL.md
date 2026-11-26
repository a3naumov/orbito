---
name: modular-backend
description: Design and extend backend modules using four-layer domain-driven design. Use for module and subdomain boundaries, layer responsibilities, domain contracts, and command or query use cases.
---

# Modular backend

## Module layout

Inspect existing module locations and namespace conventions. If the backend has no module layout, put core modules under `modules/core/<module-name>` relative to the application root.

- Use four layers called `Application`, `Domain`, `Infrastructure`, and `Presentation`. Place each subdomain directly under `Application`, `Domain`, and `Presentation`, then group its code by type using singular directory names. Use only the directories the module needs.
- In `Application/<Subdomain>/UseCase/<UseCase>/`, put a `<UseCase>Handler.php` beside a `<UseCase>Command.php` for a write or a `<UseCase>Query.php` for a read. For example, put `CreateProjectCommand.php` and `CreateProjectHandler.php` in `Application/Project/UseCase/CreateProject/`.
- Put entities and repository contracts in `Domain/<Subdomain>/Entity/` and `Domain/<Subdomain>/Repository/`. Keep the domain independent of the framework and persistence library. Application handlers work with domain types and repository contracts.
- Inject project-owned contracts into Application for technical services such as identifier generation. Place third-party calls for those services in Infrastructure adapters.
- Give each shared module its own exception types for failures it exposes. When a core Application use case calls a shared contract, catch its exceptions and translate them to exceptions owned by the core module. Preserve the original exception as `previous` and document the resulting types in `@throws`.
- Organize infrastructure adapters by dependency under `Infrastructure/Adapter/<Dependency>/`. Put persistence adapters in that dependency's `Persistence/` directory. Implement repository contracts there and map stored records to domain entities at the repository boundary.
- Let `Presentation/<Subdomain>/` adapt incoming requests to commands or queries and convert use-case results into responses. Keep transport concerns in Presentation and business rules in the domain.

Use the module's requirements to choose its use cases, schema, identifiers, API contract, and authorization.

Exercise the requested use cases through their normal entry points. Check that the changed dependencies follow the layer boundaries.
