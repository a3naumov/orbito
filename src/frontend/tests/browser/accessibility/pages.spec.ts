import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { editAtlasUrl, mockEditableProjects } from '../workspace-project-editing';
import { mockWorkspaceProjects } from '../workspace-projects';
import { mockWorkspaceSession } from '../workspace-session';

for (const [path, readySelector] of [
    ['/', '.marketing-page'],
    ['/workspace/', '.workspace-shell'],
    ['/workspace/profile', '.user-name-form'],
    ['/workspace/welcome', '.user-name-form'],
    ['/workspace/projects', '.workspace-projects table[aria-busy="false"]'],
    ['/workspace/projects/new', '.project-form'],
    [editAtlasUrl, '.project-form'],
    ['/workspace/unknown', '.workspace-error'],
    ['/workspace/sign-in', '.auth-form'],
    ['/workspace/sign-up', '.auth-form'],
] as const) {
    for (const width of [1440, 390]) {
        test(`${path} at ${width}px passes the automated WCAG A/AA scan`, async ({
            page,
        }, testInfo) => {
            await mockWorkspaceSession(
                page,
                path === '/workspace/' ||
                    path === '/workspace/profile' ||
                    path === '/workspace/welcome' ||
                    path === '/workspace/projects' ||
                    path === '/workspace/projects/new' ||
                    path === editAtlasUrl ||
                    path === '/workspace/unknown',
                path === '/workspace/welcome' ? { first_name: null, last_name: null } : undefined,
            );

            if (path === '/workspace/projects') {
                await mockWorkspaceProjects(page);
            }

            if (path === editAtlasUrl) {
                await mockEditableProjects(page);
            }
            await page.setViewportSize({ width, height: 900 });
            await page.goto(path);
            await expect(page.locator(readySelector)).toBeVisible();
            await page.evaluate(() => document.fonts.ready.then(() => undefined));

            const results = await new AxeBuilder({ page })
                .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
                .analyze();
            await testInfo.attach('axe-violations', {
                body: JSON.stringify(results.violations, null, 2),
                contentType: 'application/json',
            });
            expect(
                results.violations.map(({ id, nodes }) => ({
                    id,
                    targets: nodes.map(({ target }) => target),
                })),
            ).toEqual([]);
        });
    }
}

for (const width of [1440, 390]) {
    test(`Workspace account menu at ${width}px passes the automated WCAG A/AA scan`, async ({
        page,
    }) => {
        await mockWorkspaceSession(page, true);
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/workspace/');

        if (width === 390) {
            await page.getByRole('button', { name: 'Open workspace navigation' }).click();
        }

        await page.getByRole('button', { name: /Example User/ }).click();
        await expect(page.getByRole('menuitem', { name: 'Sign out' })).toBeVisible();
        const results = await new AxeBuilder({ page })
            .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
            .analyze();
        expect(
            results.violations.map(({ id, nodes }) => ({
                id,
                targets: nodes.map(({ target }) => target),
            })),
        ).toEqual([]);
    });
}
