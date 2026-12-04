import { expect, test } from '@playwright/test';
import type { Locator, Page } from '@playwright/test';
import { holdWorkspaceRequest, mockWorkspaceSession } from '../workspace-session';

async function capture(page: Page, target: Locator, name: string) {
    await page.evaluate(() => document.fonts.ready.then(() => undefined));
    await expect(target).toHaveScreenshot(`${name}.png`, {
        animations: 'disabled',
        scale: 'css',
        timeout: 30_000,
    });
}

for (const [size, width, height] of [
    ['desktop', 1440, 900],
    ['mobile', 390, 844],
] as const) {
    test.describe(size, () => {
        test.use({ viewport: { width, height } });

        test('app-loading matches its baseline', async ({ page }) => {
            await mockWorkspaceSession(page);
            const release = await holdWorkspaceRequest(page, '/api/auth/refresh');

            try {
                await page.goto('/workspace/');
                await expect(page.getByRole('status')).toHaveText('Loading Orbito…');
                await capture(page, page.locator('.app-loading'), `app-loading-${size}`);
            } finally {
                release();
            }
        });

        for (const [mode, button, request, pendingLabel] of [
            ['sign-in', 'Sign in', '/api/auth/login', 'Signing in…'],
            ['sign-up', 'Create account', '/api/users/register', 'Creating account…'],
        ] as const) {
            test(`${mode} validation matches its baseline`, async ({ page }) => {
                await mockWorkspaceSession(page);
                await page.goto(`/workspace/${mode}`);
                await page.getByLabel('Email address').fill('alex@orbito');
                await page.getByLabel('Password', { exact: true }).fill('123456');

                if (mode === 'sign-up') {
                    await page.getByLabel('Confirm password').fill('123456');
                }

                await page.getByRole('button', { name: button, exact: true }).click();
                await expect(page.getByText('Enter a valid email address.')).toBeVisible();
                await capture(page, page.locator('.auth-form'), `${mode}-validation-${size}`);
            });

            test(`${mode} submitting matches its baseline`, async ({ page }) => {
                await mockWorkspaceSession(page);
                const release = await holdWorkspaceRequest(page, request);

                try {
                    await page.goto(`/workspace/${mode}`);
                    await page.getByLabel('Email address').fill('alex@example.com');
                    await page.getByLabel('Password', { exact: true }).fill('test-password');

                    if (mode === 'sign-up') {
                        await page.getByLabel('Confirm password').fill('test-password');
                    }

                    await page.getByRole('button', { name: button, exact: true }).click();
                    await expect(page.getByRole('button', { name: pendingLabel })).toBeDisabled();
                    await capture(page, page.locator('.auth-form'), `${mode}-submitting-${size}`);
                } finally {
                    release();
                }
            });
        }

        test('sign-in rejected by the API matches its baseline', async ({ page }) => {
            await mockWorkspaceSession(page);
            await page.route('**/api/auth/login', (route) =>
                route.fulfill({ status: 401, json: {} }),
            );
            await page.goto('/workspace/sign-in');
            await page.getByLabel('Email address').fill('alex@example.com');
            await page.getByLabel('Password', { exact: true }).fill('test-password');
            await page.getByRole('button', { name: 'Sign in', exact: true }).click();
            await expect(page.getByRole('alert')).toHaveText('Email or password is incorrect.');
            await capture(page, page.locator('.auth-form'), `sign-in-rejected-${size}`);
        });

        for (const [items, path] of [
            ['projects', '/demo/projects'],
            ['releases', '/demo/projects/atlas/releases'],
        ] as const) {
            test(`${items} pagination matches its baseline`, async ({ page }) => {
                await page.goto(path);
                await page.getByRole('button', { name: 'Next page' }).click();
                await expect(page.getByText(`Showing 11–17 of 17 ${items}`)).toBeVisible();
                await capture(
                    page,
                    page.locator('.table-pagination'),
                    `${items}-pagination-${size}`,
                );
            });
        }
    });
}
