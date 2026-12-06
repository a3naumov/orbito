import { expect, test } from '@playwright/test';
import { atlasProject, editAtlasUrl, mockEditableProjects } from '../workspace-project-editing';
import { mockWorkspaceSession } from '../workspace-session';

for (const mode of ['create', 'edit'] as const) {
    const editing = mode === 'edit';

    for (const [size, width, height] of [
        ['desktop', 1440, 952],
        ['mobile', 390, 844],
    ] as const) {
        test(`Project ${mode} server error matches its ${size} baseline`, async ({ page }) => {
            await mockWorkspaceSession(page, true);

            if (editing) {
                await mockEditableProjects(page);
            }

            await page.route(
                editing ? `**/api/projects/${atlasProject.id}` : '**/api/projects',
                (route) =>
                    route.request().method() === (editing ? 'PUT' : 'POST')
                        ? route.fulfill({ status: 503, json: {} })
                        : route.fallback(),
            );
            await page.setViewportSize({ width, height });
            await page.goto(editing ? editAtlasUrl : '/workspace/projects/new');
            await page
                .getByRole('textbox', { name: 'Project name' })
                .fill(editing ? 'Atlas Roadmap' : 'Atlas', { timeout: 30_000 });
            await page
                .getByRole('button', { name: editing ? 'Save changes' : 'Create project' })
                .click();
            await expect(page.getByRole('alert')).toBeVisible({ timeout: 20_000 });
            await page.evaluate(() => document.fonts.ready.then(() => undefined));
            await expect(page).toHaveScreenshot(`workspace-project-${mode}-error-${size}.png`, {
                animations: 'disabled',
                fullPage: true,
                scale: 'css',
                timeout: 30_000,
            });
        });
    }
}
