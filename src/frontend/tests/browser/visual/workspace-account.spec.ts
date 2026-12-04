import { expect, test } from '@playwright/test';
import { mockWorkspaceSession } from '../workspace-session';

for (const [size, width, height] of [
    ['desktop', 1440, 900],
    ['mobile', 390, 844],
] as const) {
    test(`Workspace account menu matches its ${size} baseline`, async ({ page }) => {
        await mockWorkspaceSession(page, true);
        await page.setViewportSize({ width, height });
        await page.goto('/workspace/');

        if (size === 'mobile') {
            await page.getByRole('button', { name: 'Open workspace navigation' }).click();
        }

        await page.getByRole('button', { name: 'example@example.com' }).click();
        await expect(page.getByRole('menuitem', { name: 'Sign out' })).toBeVisible();
        await page.evaluate(() => document.fonts.ready.then(() => undefined));
        await expect(page).toHaveScreenshot(`workspace-account-${size}.png`, {
            animations: 'disabled',
            scale: 'css',
            timeout: 30_000,
        });
    });
}
