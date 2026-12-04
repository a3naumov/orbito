# Orbito frontend architecture

One Vite package serves three React applications. Landing at `/`, Workspace under `/workspace/`, and Demo under `/demo/` each have their own HTML entry, React startup, TypeScript project, and stylesheet. Demo combines a landing page, authentication screens, and a workspace for the temporary demo experience.

## Ownership

- `src/apps/landing/modules/home` owns the standalone landing page, product illustrations, and preview data. `src/apps/demo/modules/home` owns the copy served at the Demo entry.
- `src/apps/workspace/modules/auth` owns the Workspace sign-in and sign-up screens, styles, and preview data. The Workspace `home` module owns the empty index page, and the application layout provides its sidebar and main content area.
- The Demo auth, projects, tasks, settings, and profile modules own their pages, route factories, feature components, contracts, fixtures, and assets. The Demo router registers those public routes and keeps task overlays scoped to its workspace layout.
- `src/apps/demo/shared/workspace-ui` contains UI reused by workspace modules. `src/shared` contains the theme, shadcn families, brand, reusable presentation, and generic utilities.

A module exposes its public API through its root `index.ts`. Inside a module, use the destination directory's `index.ts` for cross-directory imports. Keep one React component per file, use kebab-case, and place routed pages at their router-relative paths. For example, the task view is in `pages/projects/atlas/tasks/[task-key]/` and its index owns the lazy page import. The architecture policy enforces module ownership and declares shared-to-shared dependencies.

The shared Tailwind and shadcn theme is `src/shared/ui/theme/theme.css`. Each app stylesheet scopes scanning to its own source and global shared code. Move generated shadcn components into the appropriate component family and expose them through the family and UI module entry points.

## URLs and serving

Landing's sign-in and sign-up links open `/workspace/sign-in` and `/workspace/sign-up` as separate documents. Both forms are UI previews. Workspace uses React Router with the basename `/workspace` and renders the empty Workspace layout at `/workspace/`. `/workspace` redirects to `/workspace/` and preserves query strings. Unknown Workspace pages return `404`.

Demo uses React Router with the basename `/demo`. Its authentication screens are at `/demo/sign-in` and `/demo/sign-up`, and the Demo sign-in flow opens `/demo/projects/atlas/structure`. Legacy URLs remain mapped to Demo.

Vite builds `dist/landing/index.html`, `dist/workspace/index.html`, and `dist/demo/index.html` alongside fingerprinted files in `dist/assets`. The Vite entry middleware and production Caddy configuration map public page URLs to their respective HTML documents. `/api` routes independently, and missing static assets return 404.

## Validation

- `npm run dev` serves Landing, Workspace, and Demo on port 5173. All three run with or without a configured `API_PROXY_TARGET`.
- `npm run build` checks types, lint, and architecture, then builds all three entries.
- `npm run test:architecture` validates the dependency graph, ownership, component files, and entry points. `npm run format:check` checks formatting.
- [Frontend testing](tests/README.md) covers the Landing and Workspace test suites and CI reports.
- `npm run preview` serves the production build with the same public paths. Docker production serves the build through the repository Caddy configuration.
