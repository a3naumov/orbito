import { expect, test } from '@playwright/test';
import { atlasProject } from '../workspace-project-editing';
import { mockWorkspaceSession } from '../workspace-session';

for (const [size, width, height] of [
    ['desktop', 1440, 952],
    ['mobile', 390, 844],
] as const) {
    const screenshot = {
        animations: 'disabled',
        fullPage: true,
        scale: 'css',
        timeout: 30_000,
    } as const;

    test(`Welcome steps match their ${size} baselines`, async ({ page }) => {
        await mockWorkspaceSession(page, true, { first_name: null, last_name: null });
        await page.route('**/api/projects', (route) =>
            route.fulfill({ status: 201, json: { data: atlasProject } }),
        );
        await page.setViewportSize({ width, height });
        await page.goto('/workspace/welcome');
        await expect(page.getByRole('heading', { name: 'Welcome to Orbito' })).toBeVisible({
            timeout: 30_000,
        });
        await page.evaluate(() => document.fonts.ready.then(() => undefined));
        await expect(page).toHaveScreenshot(`workspace-welcome-name-${size}.png`, screenshot);

        await page.getByLabel('First name').fill('Sofia');
        await page.getByLabel('Last name').fill('Chen');
        await page.getByRole('button', { name: 'Continue' }).click();
        await expect(
            page.getByRole('heading', { name: 'Create your first project' }),
        ).toBeVisible();
        await expect(page).toHaveScreenshot(`workspace-welcome-project-${size}.png`, screenshot);

        await page.getByLabel('Project name').fill(atlasProject.name);
        await page.getByLabel('Project key').fill(atlasProject.key);
        await page.getByRole('button', { name: 'Create project' }).click();
        await expect(page.getByRole('heading', { name: 'Your project is ready' })).toBeVisible();
        await expect(page).toHaveScreenshot(`workspace-welcome-ready-${size}.png`, screenshot);
    });

    test(`Workspace profile matches its ${size} baseline`, async ({ page }) => {
        await mockWorkspaceSession(page, true, { first_name: 'Sofia', last_name: 'Chen' });
        await page.setViewportSize({ width, height });
        await page.goto('/workspace/profile');
        await expect(page.getByLabel('First name')).toHaveValue('Sofia', { timeout: 30_000 });
        await page.evaluate(() => document.fonts.ready.then(() => undefined));
        await expect(page).toHaveScreenshot(`workspace-profile-${size}.png`, screenshot);
    });
}
