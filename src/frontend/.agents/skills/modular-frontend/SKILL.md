---
name: modular-frontend
description: "Add or refactor frontend modules with explicit public APIs, strict dependency boundaries, and integration through application composition. Use when changing feature ownership, imports between modules, or how features are wired into an application."
---

# Modular frontend

## Read the target project

Identify the application or applications, their entry points, feature boundaries,
shared code, and composition points. Use the repository's documentation,
configuration, and neighboring code to find its routing, localization, asset,
naming, and validation conventions. Use the project's existing structure and
tooling to apply the dependency rules below. Add folders and entry points when
they have a concrete role in the change.

## Enforce ownership and dependencies

- Application composition owns startup, route assembly, application-wide
  layouts and providers, and integration between modules. It consumes its
  product modules and shared code through their public APIs.
- A product module owns the screens, UI, state, data access, translations, and
  assets specific to its feature. It may use its own implementation and
  app-local or global shared code. It cannot depend on another product module
  or on application composition.
- App-local shared code serves one application. It may depend on other
  app-local shared code in that application and on global shared code. It
  cannot depend on product modules or application composition.
- Global shared code contains infrastructure or UI used across applications.
  Its internal dependencies stay within global shared code.
- Applications do not import one another's source, types, or assets. Use a
  public integration interface, such as a destination application's URL.

Keep dependencies acyclic. Give each module a narrow public API using the
project's entry-point or export convention. Access code across module boundaries
only through that API. Apply the dependency rules to relative and aliased
imports, type-only imports, re-exports, and dynamic imports.

Apply these boundaries to the feature and integrations being changed, including
when nearby code uses direct imports between product modules. Keep unrelated
architecture changes outside the task.

## Compose features in the application

Let the consuming module define the contract for what it needs. Supply
destination URLs, action callbacks, data, or UI slots from application
composition. For example, if one feature needs to link to a screen owned by
another, the application obtains the destination from the owning module's
public API and passes it to the consuming feature. Keep that wiring out of
shared infrastructure, including shared registries or event buses used to
connect features.

Keep feature pages, route-specific behavior, dictionaries, and assets with
their owner. Register routes, locales, and other application-wide integration
at the application's composition point using its existing conventions. When
screens are lazy-loaded, keep metadata and translations accessible without
loading those screens.

## Validate the change

Run the target project's relevant checks and use its existing boundary checks
when available. Review the dependency paths introduced or changed by the task
when automated checks do not cover them. Exercise the integrations affected by
the change, such as direct navigation to a route, links between applications,
locale switching, or rendering an injected UI slot.
