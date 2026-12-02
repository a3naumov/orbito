# Orbito frontend architecture

One Vite package serves the Demo React application at `/demo/`. Its landing page, authentication screens, and workspace share one HTML entry, React startup, TypeScript project, and stylesheet.

## Ownership

- `src/apps/demo/modules/home` owns the landing page, product illustrations, and the data shown in its previews.
- The auth, projects, tasks, settings, and profile modules own their pages, route factories, feature components, contracts, fixtures, and assets. The demo router registers the public routes. The workspace router composes the workspace layout and keeps task overlays scoped to it.
- `src/apps/demo/shared/workspace-ui` contains UI reused by workspace modules. `src/shared` contains the theme, shadcn families, brand, reusable presentation, and generic utilities.

A module exposes its public API through its root `index.ts`. Inside a module, use the destination directory's `index.ts` for cross-directory imports. Keep one React component per file, use kebab-case, and place routed pages at their router-relative paths. For example, the task view is in `pages/projects/atlas/tasks/[task-key]/` and its index owns the lazy page import. The architecture policy enforces module ownership and declares shared-to-shared dependencies.

The shared Tailwind and shadcn theme is `src/shared/ui/theme/theme.css`. The app stylesheet scopes scanning to Demo and global shared code. Move generated shadcn components into the appropriate component family and expose them through the family and UI module entry points.

## URLs and serving

Demo uses React Router with the basename `/demo`. The landing page is at `/demo/`, authentication is at `/demo/sign-in` and `/demo/sign-up`, and the demo sign-in flow opens `/demo/projects/atlas/structure`. Internal navigation uses React Router links.

The root URL, former `/app` URLs, and legacy auth and workspace URLs redirect to `/demo/` or the matching route under it with HTTP 308. Redirects retain query strings. Vite builds `dist/demo/index.html` alongside fingerprinted files in `dist/assets`. The Vite entry middleware and production Caddy configuration serve the same HTML for Demo deep links. `/api` routes independently, and missing static assets return 404.

## Validation

- `npm run dev` serves Demo on port 5173. The demo runs with or without a configured `API_PROXY_TARGET`.
- `npm run build` checks types, lint, and architecture, then builds the Demo entry.
- `npm run test:architecture` validates the dependency graph, ownership, component files, and entry points. `npm run format:check` checks formatting.
- `npm run preview` serves the production build with the same public paths. Docker production serves the build through the repository Caddy configuration.
