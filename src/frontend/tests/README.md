# Frontend testing

Run commands from `src/frontend` with Node.js 26.13.1. The suites exercise Landing at `/` and Workspace at `/workspace/`, `/workspace/sign-in`, and `/workspace/sign-up`. The forms use their existing UI-preview behavior, so these suites run independently of the backend. The architecture suite still checks import boundaries across all frontend source.

```sh
npm ci
npm run check:tests
npm run test:coverage
npm run build
npm exec -- playwright install chromium firefox webkit
npm run test:e2e
npm run test:accessibility
npm run test:routing
npm run test:visual
npm run test:performance
```

On Linux, pass `--with-deps` to Playwright's install command to install browser system dependencies. Keep the preview port `4173` free for browser tests. They start their own Vite preview against `dist`. The Caddy routing suite starts a temporary Docker container on a free loopback port and mounts the production configuration and built files. Visual tests also require Docker.

| Command                      | Checks and outputs                                                                                                                        |
| ---------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| `npm test`                   | Vitest unit and React component tests.                                                                                                    |
| `npm run test:coverage`      | The same tests with line and branch coverage for Landing, Workspace, and the entry routing middleware in `coverage/`.                     |
| `npm run test:e2e`           | Desktop Chromium, Firefox, WebKit, and mobile-width Chromium. Browser reports, failure screenshots, and traces go to `test-results/e2e/`. |
| `npm run test:accessibility` | Automated axe WCAG A/AA checks on both widths. Keyboard scenarios are part of E2E.                                                        |
| `npm run test:routing`       | The production redirects, direct URLs, `HEAD` requests, and static assets through Caddy.                                                  |
| `npm run test:visual`        | Compares desktop and mobile screenshots in the pinned Linux AMD64 Playwright image.                                                       |
| `npm run test:performance`   | Mobile Lighthouse performance audits of all four pages. Each page gets HTML and JSON reports in `test-results/lighthouse/`.               |

After an intentional visual change, run `npm run build` and `npm run test:visual -- --update-snapshots`, then review the PNG diffs in `tests/browser/visual/baselines/`. Use the same command after changing the Playwright version to update the baseline environment.

Frontend CI runs this matrix on relevant pushes to `main` and publishes coverage, browser diagnostics, and Lighthouse files as the `frontend-test-reports` artifact. Lighthouse scores and code-coverage percentages are recorded without thresholds.

The empty Workspace shell can produce a Lighthouse `NO_FCP` report because it has no contentful paint. The suite keeps that report and continues to the populated pages.
