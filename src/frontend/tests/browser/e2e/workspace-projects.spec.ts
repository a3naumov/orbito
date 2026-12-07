import { expect, test } from '@playwright/test';
import { mockWorkspaceProjectFailure, mockWorkspaceProjects } from '../workspace-projects';
import { holdWorkspaceRequest, mockWorkspaceSession } from '../workspace-session';

test('Projects redirects guests before requesting the list', async ({ page }) => {
    await mockWorkspaceSession(page);
    let projectRequests = 0;
    page.on('request', (request) => {
        if (new URL(request.url()).pathname === '/api/projects') {
            projectRequests++;
        }
    });
    await page.goto('/workspace/projects?page=2');
    await expect(page).toHaveURL('/workspace/sign-in');
    await expect(page.getByRole('heading', { name: 'Welcome back' })).toBeVisible();
    expect(projectRequests).toBe(0);
});

test('Projects shows a table skeleton while loading the first page', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    await mockWorkspaceProjects(page);
    const release = await holdWorkspaceRequest(page, '/api/projects?*');
    const table = page.getByRole('table', { name: 'Projects', exact: true });
    const skeleton = table.locator('.workspace-projects-skeleton-row');

    try {
        await page.goto('/workspace/projects');
        await expect(page.getByRole('heading', { name: 'All projects' })).toBeVisible();
        await expect(page.getByRole('link', { name: 'New project' })).toBeVisible();
        await expect(table).toHaveAttribute('aria-busy', 'true');
        await expect(skeleton).toHaveCount(3);
        await expect(page.getByRole('status')).toHaveText('Loading projects…');
        await expect(page.getByRole('combobox', { name: 'Rows per page' })).toBeDisabled();
        await expect(page.getByRole('button', { name: 'Next page' })).toBeDisabled();
        await expect(page.getByText('0 projects', { exact: true })).toHaveCount(0);
    } finally {
        release();
    }

    await expect(table).toHaveAttribute('aria-busy', 'false');
    await expect(skeleton).toHaveCount(0);
    await expect(table.getByText('Atlas', { exact: true })).toBeVisible();
});

test('Projects changes server pages and keeps navigation in the URL', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    await mockWorkspaceProjects(page);
    await page.goto('/workspace/');

    if (await page.evaluate(() => matchMedia('(max-width: 820px)').matches)) {
        await page.getByRole('button', { name: 'Open workspace navigation' }).click();
    }

    await page.getByRole('link', { name: 'Projects', exact: true }).click();
    await expect(page.getByRole('dialog', { name: 'Workspace navigation' })).toBeHidden();
    await expect(page).toHaveURL('/workspace/projects');
    await expect(page.getByRole('heading', { name: 'All projects' })).toBeVisible();
    await expect(page.getByText('Showing 1–20 of 47 projects')).toBeVisible();

    const table = page.getByRole('table', { name: 'Projects', exact: true });
    const pager = page.getByRole('navigation', { name: 'Pagination for projects' });
    const next = pager.getByRole('button', { name: 'Next page' });
    const release = await holdWorkspaceRequest(page, '/api/projects?*');

    try {
        await next.press('Enter');
        await expect(page).toHaveURL('/workspace/projects?page=2');
        await expect(page.getByRole('status')).toHaveText('Loading page 2…');
        await expect(table.getByText('Atlas', { exact: true })).toBeVisible();
        await expect(table.getByRole('link', { name: /^Atlas\b/ })).toHaveCount(0);
        await expect(table.getByRole('button', { name: 'Actions for Atlas' })).toBeDisabled();
        await expect(table.locator('.workspace-projects-skeleton-row')).toHaveCount(0);
        await expect(next).toBeDisabled();
    } finally {
        release();
    }

    await expect(table.getByText('Project 21', { exact: true })).toBeVisible();
    await expect(table.getByText('Atlas', { exact: true })).toHaveCount(0);
    await expect(page.getByText('Showing 21–40 of 47 projects')).toBeVisible();
    await expect(pager.getByRole('button', { name: 'Page 2', exact: true })).toHaveAttribute(
        'aria-current',
        'page',
    );

    await page.getByRole('combobox', { name: 'Rows per page' }).click();
    await page.getByRole('option', { name: '10', exact: true }).click();
    await expect(page).toHaveURL('/workspace/projects?page=1&per_page=10');
    await expect(page.getByText('Showing 1–10 of 47 projects')).toBeVisible();
    await page.goBack();
    await expect(page).toHaveURL('/workspace/projects?page=2');
    await expect(page.getByText('Showing 21–40 of 47 projects')).toBeVisible();
    await page.reload();
    await expect(page.getByText('Showing 21–40 of 47 projects')).toBeVisible();
});

test('Projects replaces an out-of-range page and preserves a valid custom size', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true);
    await mockWorkspaceProjects(page);
    const release = await holdWorkspaceRequest(page, '/api/projects?page=3&per_page=17');

    try {
        await page.goto('/workspace/projects?page=99&per_page=17&ref=qa');
        await expect(page).toHaveURL('/workspace/projects?page=3&per_page=17&ref=qa');
        await expect(page.getByRole('status')).toHaveText('Loading projects…');
        await expect(page.getByText('No projects yet.')).toHaveCount(0);
        await expect(page.getByRole('combobox', { name: 'Rows per page' })).toBeDisabled();
        await expect(page.getByRole('button', { name: 'Next page' })).toBeDisabled();
    } finally {
        release();
    }

    await expect(page.getByText('Showing 35–47 of 47 projects')).toBeVisible();
    await expect(page.getByRole('combobox', { name: 'Rows per page' })).toHaveText('17');
    await expect(page.getByRole('button', { name: 'Next page' })).toBeDisabled();
    await page.goBack();
    await expect(page).not.toHaveURL(/page=99/);
});

test('Projects can retry a failed request and show the empty list', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    await mockWorkspaceProjects(page, 0);
    await page.route(
        /\/api\/projects(?:\?|$)/,
        (route) => route.fulfill({ status: 503, json: {} }),
        { times: 1 },
    );
    await page.goto('/workspace/projects');

    await expect(page.getByRole('heading', { name: 'Service unavailable' })).toBeVisible();
    await page.getByRole('button', { name: 'Try again' }).click();
    await expect(page.getByText('No projects yet.')).toBeVisible();
    await expect(page.getByText('0 projects', { exact: true })).toBeVisible();
    const pager = page.getByRole('navigation', { name: 'Pagination for projects' });
    await expect(pager.getByRole('button', { name: 'Page 1', exact: true })).toHaveCount(0);
    await expect(pager.getByRole('button', { name: 'Previous page' })).toBeDisabled();
    await expect(pager.getByRole('button', { name: 'Next page' })).toBeDisabled();
});

test('Projects prompts the user to sign in after the protected request rejects the refreshed session', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true);
    await mockWorkspaceProjectFailure(page, 401);
    await page.goto('/workspace/projects');

    await expect(page.getByRole('heading', { name: 'Your session expired' })).toBeVisible();
    await page.getByRole('link', { name: 'Sign in', exact: true }).click();
    await expect(page).toHaveURL('/workspace/sign-in');
    await expect(page.getByRole('heading', { name: 'Welcome back' })).toBeVisible();
});

test('Projects lets a user with restricted access sign in with another account', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true);
    await mockWorkspaceProjectFailure(page, 403);
    await page.goto('/workspace/projects');

    await expect(page.getByRole('heading', { name: 'Access restricted' })).toBeVisible();
    await expect(page.getByRole('complementary')).toHaveCount(0);
    await page.getByRole('button', { name: 'Sign in with another account' }).click();
    await expect(page).toHaveURL('/workspace/sign-in');
});

for (const [failure, title] of [
    [429, 'Too many requests'],
    [500, 'Something went wrong'],
    ['offline', 'You’re offline'],
] as const) {
    test(`Projects renders the recovery screen for ${failure}`, async ({ page }) => {
        await mockWorkspaceSession(page, true);
        await mockWorkspaceProjectFailure(page, failure);
        await page.goto('/workspace/projects');

        await expect(page.getByRole('heading', { name: title })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Try again' })).toBeEnabled();
    });
}
