import { defineConfig } from '@playwright/test';

const previewUrl = 'http://127.0.0.1:4173';
const isCI = Boolean(process.env['CI']);

export default defineConfig({
    testDir: './tests/browser',
    fullyParallel: true,
    forbidOnly: isCI,
    retries: isCI ? 1 : 0,
    workers: isCI ? 2 : '50%',
    reporter: [['list'], ['html', { open: 'never' }]],
    updateSnapshots: 'none',
    snapshotPathTemplate: '{testDir}/visual/baselines/{arg}{ext}',
    use: {
        baseURL: previewUrl,
        viewport: { width: 1440, height: 900 },
        locale: 'en-US',
        timezoneId: 'UTC',
        reducedMotion: 'reduce',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    webServer: {
        command: 'npm run preview -- --host 127.0.0.1 --port 4173 --strictPort',
        url: previewUrl,
    },
    projects: [
        ...(['chromium', 'firefox', 'webkit'] as const).map((browserName) => ({
            name: browserName,
            testMatch: '**/e2e/*.spec.ts',
            use: { browserName },
        })),
        {
            name: 'mobile-chromium',
            testMatch: '**/e2e/*.spec.ts',
            use: { browserName: 'chromium', viewport: { width: 390, height: 844 } },
        },
        {
            name: 'accessibility',
            testMatch: '**/accessibility/*.spec.ts',
            use: { browserName: 'chromium' },
        },
        {
            name: 'visual',
            testMatch: '**/visual/*.spec.ts',
            timeout: 90_000,
            use: {
                browserName: 'chromium',
                deviceScaleFactor: 1,
                launchOptions: {
                    args: ['--disable-gpu', '--disable-software-rasterizer', '--no-zygote'],
                },
            },
        },
    ],
});
