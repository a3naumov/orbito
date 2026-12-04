# Frontend layers

Use this catalog to place code in the narrowest directory that owns it. Create a layer when a distinct responsibility needs a home. A small module can start with a page and its components. When a feature contains several responsibilities, group them under a feature directory that can contain its own `components/`, `store/`, `hooks/`, or `queries/`.

## Application composition and shared code

| Location | Responsibility |
| --- | --- |
| Application entry (`index.html`, `main.tsx`, `app.tsx`) | Start the application, load styles and locales, and connect its providers, router, and product modules. |
| `router/` | Assemble the route tree and route guards when that work outgrows the application entry. |
| `layouts/` | Provide shared page frames and outlets such as navigation, a sidebar, and the main content area. |
| `providers/` | Assemble application-wide React context, such as the query provider or application theme. |
| `modules/<module>/` | Own a product area and its public API. The layers below organize the internals of that module. |
| Application `shared/<module>/` | Provide UI or infrastructure reused by several modules of the same application, such as an app-specific query client. |
| Global `src/shared/<module>/` | Provide cross-application or project-wide building blocks, such as HTTP transport, UI primitives, themes, and generic utilities. |

## Product module layers

| Layer | Responsibility |
| --- | --- |
| `pages/` | Compose routed screens and connect route parameters to the feature. Place the lazy entry beside the corresponding page. |
| `routes/` | Own route path constants, URL builders, route factories, and optional route metadata. |
| `components/<family>/` | Own feature UI. Keep a component's styles, private data, and helpers with the component that uses them. |
| `hooks/` | Connect React to feature state, queries, and browser APIs. Keep reusable subscriptions and UI effects here. |
| `store/` | Own feature state, actions, and state transitions. Expose state to React through hooks. |
| `queries/` | Own query keys, query functions that call `api/`, cache settings, and invalidation. Keep mutation options here when they share query keys and invalidation with reads. |
| `mutations/` | Group mutation options and their coordination when write workflows need their own layer. Keep the underlying HTTP calls in `api/`. |
| `api/` | Own endpoint calls, request shapes, response validation, and mapping from API payloads. Use the appropriate shared HTTP client. |
| `contracts/` | Define integration data, callbacks, route destinations, and UI slots that cross a module boundary. |
| `validation/` | Own input schemas and rules reused across feature screens. Keep rules for a single form with that form. |
| `services/` | Coordinate multi-step feature workflows reused by several callers. Keep view-specific workflows in their owning page, hook, or component. |
| `utilities/` | Hold reusable, feature-specific calculations or transformations with a clear owner. |
| `fixtures/` | Hold sample data reused across the feature. Keep samples used by one component with that component. |
| `translations/` | Own the feature's dictionaries and translation namespaces. |
| `assets/` | Hold feature-owned images, icons, fonts, and other static resources. |

## Choosing a layer for data and state

- Put the HTTP request and response schema in `api/`, query options in `queries/`, and React subscriptions in `hooks/`. Keep transient UI state with the component that owns it. Use `store/` for client state shared by several consumers or managed outside React.
- A product module owns its own query keys. Its hooks consume those options through the `queries/` entry point. Application composition wires the shared provider, and the shared query client supplies cache infrastructure.
- Keep tests and their fixtures in the locations defined by the project. Use component scope for a single component and module or suite scope for shared test cases.
