import { expect, test } from '@playwright/test';
import { atlasProject, mockEditableProjects } from '../workspace-project-editing';
import { mockWorkspaceSession } from '../workspace-session';

for (const [size, width, height] of [
    ['desktop', 1440, 952],
    ['mobile', 390, 844],
] as const) {
    test(`Project created toast matches its ${size} baseline`, async ({ page }) => {
        await page.clock.install();
        await mockWorkspaceSession(page, true);
        await mockEditableProjects(page);
        await page.route('**/api/projects', (route) =>
            route.fulfill({
                status: 201,
                json: { data: atlasProject },
            }),
        );
        await page.setViewportSize({ width, height });
        await page.goto('/workspace/projects/new');
        await page.getByRole('textbox', { name: 'Project name' }).fill(atlasProject.name);
        await page.getByRole('textbox', { name: 'Project key' }).fill(atlasProject.key);
        await page
            .getByRole('textbox', { name: 'Description' })
            .fill(atlasProject.description ?? '');
        await page.clock.pauseAt(await page.evaluate(() => Date.now() + 1_000));
        await page.getByRole('button', { name: 'Create project' }).click();
        const project = page.getByRole('row', { name: 'Atlas' });
        await expect
            .poll(
                async () => {
                    await page.clock.runFor(1);

                    return project.isVisible();
                },
                { intervals: [100], timeout: 20_000 },
            )
            .toBe(true);
        await expect(page.getByText('Atlas is ready for its first tasks.')).toBeVisible();
        await page.evaluate(() => document.fonts.ready.then(() => undefined));
        await expect(page).toHaveScreenshot(`project-created-toast-${size}.png`, {
            animations: 'disabled',
            scale: 'css',
            timeout: 30_000,
        });
    });
}
