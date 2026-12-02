# Orbito frontend architecture

One Vite package serves two independent React applications. Landing owns the public website at `/`. Workspace owns the demo sign-in, registration, and product screens under `/app/`. Each has its own HTML, React entry, TypeScript project, and stylesheet.

## Ownership

- `src/apps/landing/modules/home` owns the landing page, product illustrations, and the data shown in its previews.
- `src/apps/workspace/modules` contains auth, projects, tasks, settings, and profile. Each module owns its pages, route factories, feature components, contracts, fixtures, and assets. The workspace router passes cross-module values through props and composes the workspace layout.
- `src/apps/workspace/shared/workspace-ui` contains UI reused by workspace modules. `src/shared` contains the theme, shadcn families, brand, application-neutral presentation, and generic utilities.

A module exposes its public API through its root `index.ts`. Inside a module, use the destination directory's `index.ts` for cross-directory imports. Keep one React component per file, use kebab-case, and place routed pages at their router-relative paths. For example, the task view is in `pages/projects/atlas/tasks/[task-key]/` and its index owns the lazy page import. Product modules and applications each have independent dependency boundaries. Shared-to-shared dependencies are declared in the architecture policy.

The shared Tailwind and shadcn theme is `src/shared/ui/theme/theme.css`. Each app stylesheet scopes scanning to its own source and global shared code. Move generated shadcn components into the appropriate component family and expose them through that family's and the UI module's entry points.

## URLs and serving

Landing links to `/app/sign-in` and `/app/sign-up` with ordinary anchors. Workspace uses React Router with the basename `/app` and a demo landing destination of `/app/projects/atlas/structure`. Links back to the public website load the landing document.

Legacy auth and workspace URLs redirect with HTTP 308 and retain query strings. `/app` redirects to `/app/`. Workspace deep links receive the workspace HTML. Vite builds `dist/landing/index.html` and `dist/workspace/index.html` alongside fingerprinted files in `dist/assets`. The Vite entry middleware and production Caddy configuration map public paths to these files. `/api` is routed independently and missing static assets return 404.

## Validation

- `npm run dev` serves both applications on port 5173. The demo runs with or without a configured `API_PROXY_TARGET`.
- `npm run build` checks the app and tooling types, lint, and architecture, then builds both documents.
- `npm run test:architecture` validates the dependency graph, ownership, component files, and entry points. `npm run format:check` checks formatting.
- `npm run preview` serves the production build with the same public paths. Docker production routes the build through the repository Caddy configuration.
