import { expect, test } from '@playwright/test';
import { mockWorkspaceSession } from '../workspace-session';

for (const [name, path, readySelector] of [
    ['landing', '/', '.marketing-page'],
    ['workspace', '/workspace/', '.workspace-shell'],
    ['sign-in', '/workspace/sign-in', '.auth-form'],
    ['sign-up', '/workspace/sign-up', '.auth-form'],
] as const) {
    for (const [size, width, height] of [
        ['desktop', 1440, 900],
        ['mobile', 390, 844],
    ] as const) {
        test(`${name} matches its ${size} baseline`, async ({ page }) => {
            await mockWorkspaceSession(page, name === 'workspace');
            await page.setViewportSize({ width, height });
            await page.goto(path);
            await expect(page.locator(readySelector)).toBeVisible();
            await page.evaluate(async () => {
                await document.fonts.ready;
                await Promise.all([...document.images].map((image) => image.decode()));
            });
            await expect(page).toHaveScreenshot(`${name}-${size}.png`, {
                animations: 'disabled',
                fullPage: true,
                scale: 'css',
                timeout: 30_000,
            });
        });
    }
}
