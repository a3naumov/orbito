---
name: modular-frontend
description: Organize or refactor a Vite and React frontend into independent applications with owned product modules, explicit public APIs, and enforced import boundaries. Use for architecture, routing, assets, localization, and cross-module composition.
---

# Modular frontend

Read the target frontend's architecture guide, package scripts, application entries, TypeScript and Vite configuration, and import checks. Discover the actual app names, URL prefixes, locales, and server entry mappings from the project. Keep project-specific values in project configuration and documentation.

## Applications and ownership

- Keep each application under `src/apps/<app>`, with its own `index.html`, `main.tsx`, `app.tsx`, stylesheet, and TypeScript configuration. One Vite package builds the separate HTML inputs and shared assets into `dist`. Map each application's public routes to its HTML entry in development, preview, and production.
- Applications integrate through public URLs and ordinary anchors that load the destination document. Keep peer source, assets, types, dictionaries, and app-local shared code private.
- Put product modules in `src/apps/<app>/modules/<module>`. Treat each as an app-private package with one public `index.ts` and no individual package manifest. It owns its pages, components, routes, feature state, fixtures, translations, assets, and data access.
- Application composition owns startup, route assembly, layouts, providers, locale registration, and integration configuration. Put product screens, including fallback or development screens, in the module that owns them. Keep app-level TSX in entries, layouts, providers, and router assembly.
- Put reusable app-local modules in `src/apps/<app>/shared/<module>` and infrastructure reused across applications in `src/shared/<module>`. Use the narrowest scope that serves the callers.

## Public APIs and source layout

Composition may consume its own product modules and app-local shared modules. Product modules may consume their own internals and their application's shared modules. Both may consume global shared modules. App-local shared may consume app-local and global shared modules. Global shared only depends on global shared. Declare allowed edges between shared modules in the project's architecture policy, enforce them in the architecture checks, and keep the dependency graphs acyclic.

Read the [layer catalog](references/layers.md) when planning a module's directory structure or deciding where code belongs.

- A module root contains its public `index.ts` and directories. Access other modules only through their root API. Keep nested entry points private outside the owning module.
- Every nested code directory has an `index.ts`. Across directories inside a module, use the destination directory's entry point. Implementations in the same directory may import sibling files. Root and intermediate barrels re-export through their immediate children. Avoid importing the current directory's or an ancestor's barrel from an implementation file. Import styles and assets directly. Asset-only directories need no TypeScript barrel.
- Use kebab-case under `src`. Allow bracketed dynamic segments in route folders and dot-separated suffixes such as `.d.ts`, `.test.tsx`, or locale codes in asset filenames. Define one React component per source file. Keep contexts, variants, and state in adjacent `.ts` files.
- Group related components under `components/<family>`, including their private helpers. Keep module-wide contracts, fixture data, translations, and routes in purpose-specific directories. Add directories when they have content.
- When a feature owns a store and React hooks that use it, keep them under that feature's directory. Put state and actions in `store/` and React integration in `hooks/`. Hooks consume the store through its directory entry point.
- Keep query keys, cache options, and query functions that call the feature's API in `queries/`. Keep HTTP requests and API response validation in `api/`. React hooks that consume queries belong in `hooks/`.
- In module root `index.ts` files, group public exports under title-case headings between matching 77-character `=` dividers. Leave a blank line between the banner and exports and between sections. Use this order and omit empty sections: Pages, Routes, Components, Hooks, Theme, Runtime, Language, Utilities, Translations, Contracts. Keep exports from the same child entry point together. Nested and application entry points use ordinary exports.

## Routes and composition

- Mirror router-relative URL segments inside the owning module's `pages/`. Use `pages/page.tsx` for its app-root route and `not-found.tsx` for a wildcard screen. A parameter such as `:personId` maps to `[person-id]`. Keep the application's public basename out of the page tree.
- Declare each routed lazy page once at module scope in the adjacent route directory's `index.ts`. Re-export it through the intermediate page entry points. Keep paths, URL builders, route factories, and optional catalog metadata in `routes/`. Register routes explicitly in application composition. Let a single-page application compose its root page directly when it has no router.
- Use typed integration contracts for a consuming module's destination paths, action callbacks, data, and UI slots. The application obtains values from their owners' public APIs and passes them to consumers. Keep route-specific validation and integration in the application. Avoid sibling imports, service locators, event buses, and shared business-route registries.
- Keep paths passed to the router relative to its basename. Use public URLs, including the prefix where applicable, for cross-document links and clipboard links. Loading a module's contracts or route metadata must leave its lazy page implementations unloaded.

## Styles, assets, and localization

- Keep the public shared theme and reusable shadcn primitives in the global UI module. Put primitives in component families with per-component files and child entry points. Point the shadcn configuration at the shared theme, then normalize generated imports and exports to the existing ownership and family structure. Each application stylesheet imports the theme and scopes Tailwind discovery to that application's source and required global shared source.
- Keep product assets and dictionaries with their owning module. Pass data into shared presentation components through props. Preserve the project's existing locale set, namespace ownership, interpolation and plural parity, and language preference across documents when localization is present. Each app registers its own and required shared resources.
- Preserve existing behavior when reorganizing code. Keep development-only routes and their lazy implementations behind the development condition. Preserve the scope of demo state and persistence requested by the task.

## Validation

Run the frontend's formatting, lint, build, and architecture commands. Check ordinary, type-only, relative, aliased, dynamic, and re-export dependencies against the same rules. Verify direct and nested URLs, cross-document navigation, legacy redirects, static assets, and affected layouts on desktop and mobile. Check locale switching and parity when applicable. Update project architecture and command documentation when those contracts change.
