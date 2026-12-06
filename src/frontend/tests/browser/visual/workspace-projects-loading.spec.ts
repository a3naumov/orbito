import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';
import { mockWorkspaceProjects } from '../workspace-projects';
import { holdWorkspaceRequest, mockWorkspaceSession } from '../workspace-session';

async function captureProjectsLoading(page: Page, name: string) {
    await page.evaluate(() => document.fonts.ready.then(() => undefined));
    await expect(page).toHaveScreenshot(`${name}.png`, {
        animations: 'disabled',
        scale: 'css',
        timeout: 30_000,
    });
}

for (const [size, width, height] of [
    ['desktop', 1440, 952],
    ['mobile', 390, 844],
] as const) {
    test(`Workspace projects loading skeleton matches its ${size} baseline`, async ({ page }) => {
        await mockWorkspaceSession(page, true);
        await mockWorkspaceProjects(page);
        await page.setViewportSize({ width, height });
        const release = await holdWorkspaceRequest(page, '/api/projects?*');

        try {
            await page.goto('/workspace/projects');
            await expect(page.getByRole('status')).toHaveText('Loading projects…', {
                timeout: 20_000,
            });
            await captureProjectsLoading(page, `workspace-projects-loading-${size}`);
        } finally {
            release();
        }
    });
}

test('Workspace projects loading the next page matches its desktop baseline', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    await mockWorkspaceProjects(page);
    await page.setViewportSize({ width: 1440, height: 952 });
    await page.goto('/workspace/projects?per_page=5');
    await expect(page.getByText('Showing 1–5 of 47 projects')).toBeVisible({ timeout: 20_000 });
    const release = await holdWorkspaceRequest(page, '/api/projects?*');

    try {
        await page.getByRole('button', { name: 'Next page' }).click();
        await expect(page.getByRole('status')).toHaveText('Loading page 2…');
        await captureProjectsLoading(page, 'workspace-projects-page-loading-desktop');
    } finally {
        release();
    }
});
