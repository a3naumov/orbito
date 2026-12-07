# Orbito frontend architecture

One Vite package serves three React applications. Landing at `/`, Workspace under `/workspace/`, and Demo under `/demo/` each have their own HTML entry, React startup, TypeScript project, and stylesheet. Demo combines a landing page, authentication screens, and a workspace for the temporary demo experience.

## Ownership

- `src/apps/landing/modules/home` owns the standalone landing page, product illustrations, and preview data. `src/apps/demo/modules/home` owns the copy served at the Demo entry.
- `src/apps/workspace/modules/auth` owns authentication and session state. The Workspace `profile` module owns the name form, welcome flow, and profile page. The `home` module owns the index page, and the application layout provides its sidebar and main content area.
- The Demo auth, projects, tasks, settings, and profile modules own their pages, route factories, feature components, contracts, fixtures, and assets. The Demo router registers those public routes and keeps task overlays scoped to its workspace layout.
- `src/apps/demo/shared/workspace-ui` contains UI reused by workspace modules. `src/shared` contains the theme, shadcn families, brand, reusable presentation, and generic utilities.
- `src/shared/api` owns the Axios clients for same-origin `/api` requests. Product modules import `apiClient` for protected requests and `publicApiClient` for public endpoints through `@/shared/api`.
- Workspace provides one TanStack Query client from `src/apps/workspace/shared/query`. Product modules own query keys and options in `queries/` and implement their HTTP requests in `api/`.
- Workspace forms use TanStack Form for field and submission state, Zod for validation and request normalization, and feature API error mappers for rejected requests. Forms focus invalid inputs through `src/apps/workspace/shared/forms`.
- Workspace modules declare breadcrumb trails with their routes in `routes/breadcrumbs.ts`. The workspace layout combines the public route metadata and renders the matching trail through `src/apps/workspace/shared/breadcrumbs`.
- `src/apps/workspace/shared/error-screen` owns Workspace recovery screens. The application selects them for unknown routes, expired sessions, session restoration failures, and project list failures.
- `src/shared/pagination` owns paginated response decoding, URL pagination state, and the table footer. Workspace Projects renders the server-paginated list from `/api/projects` with TanStack Table. TanStack Query fetches by URL page and page size. Creating, renaming, and archiving a project invalidate the cached list pages. Demo uses the same footer for its local lists.

A module exposes its public API through its root `index.ts`. Inside a module, use the destination directory's `index.ts` for cross-directory imports. Keep one React component per file, use kebab-case, and place routed pages at their router-relative paths. For example, the task view is in `pages/projects/atlas/tasks/[task-key]/` and its index owns the lazy page import. The architecture policy enforces module ownership and declares shared-to-shared dependencies.

The shared Tailwind and shadcn theme is `src/shared/ui/theme/theme.css`. It imports color tokens by role and shared component styles from `src/shared/ui/theme/styles/`. Landing, Workspace, and shared component styles use those tokens. Each app stylesheet scopes scanning to its own source and global shared code. Move generated shadcn components into the appropriate component family and expose them through the family and UI module entry points.

## URLs and serving

Landing's sign-in and sign-up links open `/workspace/sign-in` and `/workspace/sign-up` as separate documents. Workspace uses React Router with the basename `/workspace`. The home, profile, welcome, and project routes require an authenticated session. The project list accepts `page` and `per_page`. Authenticated users with a missing name or an unfinished welcome flow in this browser go to `/workspace/welcome`. The browser stores progress by account ID. Opening the first project completes the flow and routes to its editor. Other authenticated users open `/workspace/` after sign-in and can open `/workspace/profile` from the account menu. `/workspace` redirects to `/workspace/` and preserves query strings. Caddy and Vite serve the Workspace HTML entry for page URLs under `/workspace/`. React Router shows `Page not found` for unmatched routes in an authenticated session.

Demo uses React Router with the basename `/demo`. Its authentication screens are at `/demo/sign-in` and `/demo/sign-up`, and the Demo sign-in flow opens `/demo/projects/atlas/structure`. Legacy URLs remain mapped to Demo.

Vite builds `dist/landing/index.html`, `dist/workspace/index.html`, and `dist/demo/index.html` alongside fingerprinted files in `dist/assets`. The Vite entry middleware and production Caddy configuration map public page URLs to their respective HTML documents. `/api` routes independently, and missing static assets return 404.

## Workspace authentication

Workspace connects its session to the shared API client at startup. The client adds the current Bearer token to protected requests, refreshes it on `401`, and retries the request once. Registration, login, and refresh use the public client. Registration creates the account and then signs in with the same credentials. The browser sends the HttpOnly refresh cookie, and the session keeps the JWT access token in memory.

The Zustand store publishes the session status. During sign-in and restoration, TanStack Query fetches and caches `/users/me` before the store grants access to protected routes. The Workspace `shared/current-user` module owns that API and cache entry. Saving names updates the same entry, which the account menu reads for the name, initials, and email. Sign-out uses the public client to call `/api/auth/logout`. The server revokes the refresh session and expires the cookie. After confirmation, Workspace clears the access token and query cache and redirects to sign-in. Starting a new sign-in session or losing the current session also clears the query cache.

For local authentication, run `make dev` and open `http://localhost` or the configured Caddy port. The browser origin must match backend `APP_URL` for login and refresh. The backend needs the [JWT keys and database migrations](../backend/modules/core/auth/README.md#setup). Browser tests supply their own API responses.

## Validation

- `npm run dev` serves Landing, Workspace, and Demo on port 5173. Set `API_PROXY_TARGET` to proxy `/api` when running Vite with a backend.
- `npm run build` checks types, lint, and architecture, then builds all three entries.
- `npm run test:architecture` validates the dependency graph, ownership, component files, and entry points.
- `npm run format` uses `.oxlintrc.format.mjs` to add braces first and blank lines before control statements and `return` second, then formats the files with Oxfmt. `npm run format:check` checks both style rules and Oxfmt output without editing files.
- [Frontend testing](tests/README.md) covers the Landing and Workspace test suites and CI reports.
- `npm run preview` serves the production build with the same public paths. Docker production serves the build through the repository Caddy configuration.
