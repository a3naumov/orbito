import { expect, test } from '@playwright/test';
import { mockWorkspaceProjectFailure } from '../workspace-projects';
import { mockWorkspaceSession } from '../workspace-session';

for (const [status, title] of [
    [401, 'Your session expired'],
    [403, 'Access restricted'],
    [404, 'Page not found'],
    [429, 'Too many requests'],
    [500, 'Something went wrong'],
    [503, 'Service unavailable'],
    ['offline', 'You’re offline'],
] as const) {
    const viewports = [{ name: 'desktop', width: 1440, height: 952 }];

    if (status === 404 || status === 'offline') {
        viewports.push({ name: 'mobile', width: 390, height: 844 });
    }

    for (const { name, width, height } of viewports) {
        test(`Workspace error ${status} matches its ${name} baseline`, async ({ page }) => {
            await mockWorkspaceSession(page, true);
            await page.setViewportSize({ width, height });

            if (status === 404) {
                await page.goto('/workspace/unknown');
            } else {
                await mockWorkspaceProjectFailure(page, status);
                await page.goto('/workspace/projects');
            }

            await expect(page.getByRole('heading', { name: title })).toBeVisible({
                timeout: 25_000,
            });
            await page.evaluate(() => document.fonts.ready.then(() => undefined));
            await expect(page).toHaveScreenshot(`workspace-error-${status}-${name}.png`, {
                animations: 'disabled',
                scale: 'css',
                timeout: 30_000,
            });
        });
    }
}
