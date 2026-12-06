import { expect, test } from '@playwright/test';
import { mockWorkspaceProjects } from '../workspace-projects';
import { mockWorkspaceSession } from '../workspace-session';

for (const [size, width, height] of [
    ['desktop', 1440, 952],
    ['mobile', 390, 844],
] as const) {
    test(`Project created toast matches its ${size} baseline`, async ({ page }) => {
        await page.clock.install();
        await mockWorkspaceSession(page, true);
        await mockWorkspaceProjects(page, 1);
        await page.route('**/api/projects', (route) =>
            route.fulfill({
                status: 201,
                json: {
                    data: {
                        id: '01992380-54a3-7b10-ab3b-a27be1054cf5',
                        name: 'Atlas',
                        user_id: '01992380-54a3-7b10-ab3b-a27be1054cf4',
                    },
                },
            }),
        );
        await page.setViewportSize({ width, height });
        await page.goto('/workspace/projects/new');
        await page.getByRole('textbox', { name: 'Project name' }).fill('Atlas');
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
