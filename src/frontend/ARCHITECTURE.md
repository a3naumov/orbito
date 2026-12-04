# Orbito frontend architecture

One Vite package serves two React applications. Landing at `/` and Demo at `/demo/` each have their own HTML entry, React startup, TypeScript project, and stylesheet. Demo combines a landing page, authentication screens, and a workspace for the temporary demo experience.

## Ownership

- `src/apps/landing/modules/home` owns the standalone landing page, product illustrations, and preview data. `src/apps/demo/modules/home` owns the copy served at the Demo entry.
- The auth, projects, tasks, settings, and profile modules own their pages, route factories, feature components, contracts, fixtures, and assets. The demo router registers the public routes. The workspace router composes the workspace layout and keeps task overlays scoped to it.
- `src/apps/demo/shared/workspace-ui` contains UI reused by workspace modules. `src/shared` contains the theme, shadcn families, brand, reusable presentation, and generic utilities.

A module exposes its public API through its root `index.ts`. Inside a module, use the destination directory's `index.ts` for cross-directory imports. Keep one React component per file, use kebab-case, and place routed pages at their router-relative paths. For example, the task view is in `pages/projects/atlas/tasks/[task-key]/` and its index owns the lazy page import. The architecture policy enforces module ownership and declares shared-to-shared dependencies.

The shared Tailwind and shadcn theme is `src/shared/ui/theme/theme.css`. Each app stylesheet scopes scanning to its own source and global shared code. Move generated shadcn components into the appropriate component family and expose them through the family and UI module entry points.

## URLs and serving

Landing's sign-in and sign-up links open the existing Demo authentication screens as separate documents. Demo uses React Router with the basename `/demo`. Its landing page is at `/demo/`, authentication is at `/demo/sign-in` and `/demo/sign-up`, and the demo sign-in flow opens `/demo/projects/atlas/structure`.

Former `/app` URLs and legacy auth and workspace URLs redirect to `/demo/` or the matching route under it with HTTP 308. Redirects retain query strings. Vite builds `dist/landing/index.html` and `dist/demo/index.html` alongside fingerprinted files in `dist/assets`. The Vite entry middleware and production Caddy configuration serve the HTML for Landing and Demo, including Demo deep links. `/api` routes independently, and missing static assets return 404.

## Validation

- `npm run dev` serves Landing and Demo on port 5173. Both run with or without a configured `API_PROXY_TARGET`.
- `npm run build` checks types, lint, and architecture, then builds both entries.
- `npm run test:architecture` validates the dependency graph, ownership, component files, and entry points. `npm run format:check` checks formatting.
- `npm run preview` serves the production build with the same public paths. Docker production serves the build through the repository Caddy configuration.
