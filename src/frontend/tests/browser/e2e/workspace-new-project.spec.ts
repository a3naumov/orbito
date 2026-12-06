import { expect, test } from '@playwright/test';
import { mockWorkspaceProjects } from '../workspace-projects';
import { holdWorkspaceRequest, mockWorkspaceSession } from '../workspace-session';

const newProjectPath = '/workspace/projects/new';
const projectsPath = '/workspace/projects';
const projectsApi = '/api/projects';
const createdProject = {
    id: '01992380-54a3-7b10-ab3b-a27be1054cf5',
    name: 'Launch plan',
    user_id: '01992380-54a3-7b10-ab3b-a27be1054cf4',
};

test('New project redirects guests to sign-in', async ({ page }) => {
    await mockWorkspaceSession(page);
    await page.goto(newProjectPath);
    await expect(page).toHaveURL('/workspace/sign-in');
    await expect(page.getByRole('heading', { name: 'Welcome back' })).toBeVisible();
});

test('New project opens from the list and Cancel restores pagination', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    await mockWorkspaceProjects(page);
    const listUrl = `${projectsPath}?page=2&per_page=10`;
    await page.goto(listUrl);
    await page.getByRole('link', { name: 'New project' }).click();
    await expect(page).toHaveURL(newProjectPath);
    await expect(page.getByRole('heading', { name: 'New project', level: 1 })).toBeVisible();
    await page.getByRole('textbox', { name: 'Project name' }).fill('Discarded draft');
    await page.getByRole('link', { name: 'Cancel' }).click();
    await expect(page).toHaveURL(listUrl);
    await expect(page.getByText('Showing 11–20 of 47 projects')).toBeVisible();

    await page.goto(newProjectPath);
    await page.getByRole('navigation', { name: 'Breadcrumb' }).getByRole('link').click();
    await expect(page).toHaveURL(projectsPath);
});

test('New project validates the name in the browser and displays backend validation', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true);
    let requests = 0;
    const message = 'The project name is invalid.';
    await page.route(`**${projectsApi}`, (route) => {
        requests++;

        return route.fulfill({
            status: 422,
            json: {
                error: {
                    code: 'validation_failed',
                    message,
                    details: { name: [message] },
                },
            },
        });
    });
    await page.goto(newProjectPath);
    const name = page.getByRole('textbox', { name: 'Project name' });
    const submit = page.getByRole('button', { name: 'Create project' });
    await name.fill('   ');
    await expect(submit).toBeDisabled();
    await name.fill('🚀'.repeat(256));
    await submit.click();
    await expect(name).toHaveAccessibleDescription('Use 255 characters or fewer.');
    await expect(name).toBeFocused();
    expect(requests).toBe(0);

    await name.fill('Launch plan');
    await submit.click();
    await expect(name).toHaveAccessibleDescription(message);
    await expect(name).toHaveValue('Launch plan');
    await expect(name).toBeFocused();
    expect(requests).toBe(1);
});

test('New project keeps the name after a failed request and allows a retry', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    await mockWorkspaceProjects(page);
    let requests = 0;
    await page.route(`**${projectsApi}`, (route) => {
        requests++;

        return requests === 1
            ? route.fulfill({ status: 503, json: {} })
            : route.fulfill({ status: 201, json: { data: createdProject } });
    });
    await page.goto(newProjectPath);
    const name = page.getByRole('textbox', { name: 'Project name' });
    const submit = page.getByRole('button', { name: 'Create project' });
    await name.fill(createdProject.name);
    await submit.click();
    await expect(page.getByRole('alert')).toHaveText('Couldn’t create the project. Try again.');
    await expect(name).toHaveValue(createdProject.name);
    await submit.click();
    await expect(page).toHaveURL(projectsPath);
    await expect(page.getByText('Project “Launch plan” created.')).toBeVisible();
    expect(requests).toBe(2);
});

test('New project submits once and refreshes the list after success', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    let requests = 0;
    let projects: (typeof createdProject)[] = [];
    await page.route(`**${projectsApi}?*`, (route) =>
        route.fulfill({
            json: {
                data: projects,
                meta: { current_page: 1, per_page: 20, total: projects.length, last_page: 1 },
            },
        }),
    );
    await page.route(`**${projectsApi}`, async (route) => {
        requests++;
        expect(route.request().method()).toBe('POST');
        expect(await route.request().headerValue('authorization')).toBe('Bearer access-1');
        expect(route.request().postDataJSON()).toEqual({ name: createdProject.name });
        projects = [createdProject];
        await route.fulfill({ status: 201, json: { data: createdProject } });
    });
    await page.goto(projectsPath);
    await expect(page.getByText('No projects yet.')).toBeVisible();
    await page.getByRole('link', { name: 'New project' }).click();
    const name = page.getByRole('textbox', { name: 'Project name' });
    await name.fill(`  ${createdProject.name}  `);
    const release = await holdWorkspaceRequest(page, projectsApi);

    try {
        await page.getByRole('button', { name: 'Create project' }).click();
        await expect(page.getByRole('button', { name: 'Creating project…' })).toBeDisabled();
        await expect(name).toHaveAttribute('readonly');
        await name.press('Enter');
    } finally {
        release();
    }

    await expect(page).toHaveURL(projectsPath);
    await expect(page.getByText('Project “Launch plan” created.')).toBeVisible();
    await expect(page.getByRole('row', { name: 'Launch plan' })).toBeVisible();
    await expect(page.getByText('Showing 1–1 of 1 project')).toBeVisible();
    expect(requests).toBe(1);
});
