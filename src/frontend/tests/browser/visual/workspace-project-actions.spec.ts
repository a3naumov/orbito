import { expect, test } from '@playwright/test';
import { editAtlasUrl, mockEditableProjects } from '../workspace-project-editing';
import { mockWorkspaceSession } from '../workspace-session';

for (const [size, width, height] of [
    ['desktop', 1440, 952],
    ['mobile', 390, 844],
] as const) {
    test(`Workspace project actions match their ${size} baselines`, async ({ page }) => {
        await mockWorkspaceSession(page, true);
        await mockEditableProjects(page);
        await page.setViewportSize({ width, height });
        await page.goto('/workspace/projects');
        await page.getByRole('button', { name: 'Actions for Atlas' }).click({ timeout: 20_000 });
        const menu = page.getByRole('menu');
        await expect(menu.getByRole('menuitem')).toHaveCount(2);
        await page.evaluate(() => document.fonts.ready.then(() => undefined));
        const screenshot = { animations: 'disabled', scale: 'css', timeout: 30_000 } as const;
        await expect(page).toHaveScreenshot(`workspace-project-actions-${size}.png`, screenshot);

        await menu.getByRole('menuitem', { name: 'Edit project' }).click();
        await expect(page).toHaveURL(editAtlasUrl);
        await page.getByRole('textbox', { name: 'Project name' }).fill('Atlas Roadmap', {
            timeout: 20_000,
        });
        await expect(page.getByRole('button', { name: 'Save changes' })).toBeEnabled();
        await expect(page).toHaveScreenshot(`workspace-project-edit-${size}.png`, screenshot);

        await page.getByRole('button', { name: 'Archive project' }).click();
        await expect(page.getByRole('dialog', { name: 'Archive Atlas?' })).toBeVisible();
        await expect(page).toHaveScreenshot(`workspace-project-archive-${size}.png`, screenshot);
    });
}
