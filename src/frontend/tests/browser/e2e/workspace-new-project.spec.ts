import { expect, test } from '@playwright/test';
import { mockWorkspaceProjects } from '../workspace-projects';
import { holdWorkspaceRequest, mockWorkspaceSession } from '../workspace-session';

const newProjectPath = '/workspace/projects/new';
const projectsPath = '/workspace/projects';
const projectsApi = '/api/projects';
const createdProject = {
    id: '01992380-54a3-7b10-ab3b-a27be1054cf5',
    name: 'Launch plan',
    key: 'LP',
    description: 'Plan the next launch.',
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
    const breadcrumbs = page.getByRole('navigation', { name: 'Breadcrumb' });
    const allProjects = breadcrumbs.getByRole('link', { name: 'All projects' });
    await expect(breadcrumbs.locator('[aria-current="page"]')).toHaveText('New project');
    await expect(allProjects).toHaveAttribute('href', listUrl);
    await page.getByRole('textbox', { name: 'Project name' }).fill('Discarded draft');
    await page.getByRole('link', { name: 'Cancel' }).click();
    await expect(page).toHaveURL(listUrl);
    await expect(page.getByText('Showing 11–20 of 47 projects')).toBeVisible();

    await page.goto(newProjectPath);
    await expect(allProjects).toHaveAttribute('href', projectsPath);
    await allProjects.click();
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
    await page.getByRole('textbox', { name: 'Project key' }).fill('LP');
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

test('New project suggests a key until it is edited and shows field validation', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true);
    let requests = 0;
    const message = 'This project key is already in use.';
    await page.route(`**${projectsApi}`, (route) => {
        requests++;
        expect(route.request().postDataJSON()).toMatchObject({ key: 'RD12345678' });

        return route.fulfill({
            status: 422,
            json: { error: { message, details: { key: [message] } } },
        });
    });
    await page.goto(newProjectPath);
    const name = page.getByRole('textbox', { name: 'Project name' });
    const key = page.getByRole('textbox', { name: 'Project key' });
    const description = page.getByRole('textbox', { name: 'Description' });
    const submit = page.getByRole('button', { name: 'Create project' });
    await name.fill('Atlas');
    await expect(key).toHaveValue('ATL');
    await name.fill('Atlas Roadmap');
    await expect(key).toHaveValue('AR');
    await name.fill('Atlas Roadmap For The Next Release With Shared Project Updates Today');
    await expect(key).toHaveValue('ARFTNRWSPU');
    await key.fill('a1234567890');
    await name.fill('Roadmap');
    await expect(key).toHaveValue('A1234567890');
    await description.fill('я'.repeat(2001));
    await submit.click();
    await expect(key).toBeFocused();
    await expect(key).toHaveAccessibleDescription(/Use 2 to 10 letters and digits/);
    await expect(description).toHaveAccessibleDescription('Use 2,000 characters or fewer.');
    expect(requests).toBe(0);

    await key.fill('rd12345678');
    await description.fill(createdProject.description);
    await submit.click();
    await expect(key).toBeFocused();
    await expect(key).toHaveAccessibleDescription(new RegExp(message));
    await expect(key).toHaveValue('RD12345678');
    await expect(description).toHaveValue(createdProject.description);
    expect(requests).toBe(1);
});

test('New project keeps the draft after a server error and allows a retry', async ({ page }) => {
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
    const key = page.getByRole('textbox', { name: 'Project key' });
    const description = page.getByRole('textbox', { name: 'Description' });
    const submit = page.getByRole('button', { name: 'Create project' });
    await name.fill(createdProject.name);
    await key.fill(createdProject.key);
    await description.fill(createdProject.description);
    await submit.click();
    const alert = page.getByRole('alert');
    await expect(alert.getByText('Couldn’t create project', { exact: true })).toBeVisible();
    await expect(alert).toContainText('Your project details are still in the form.');
    await expect(name).toHaveValue(createdProject.name);
    await expect(key).toHaveValue(createdProject.key);
    await expect(description).toHaveValue(createdProject.description);
    await submit.click();
    await expect(page).toHaveURL(projectsPath);
    await expect(page.getByText('Launch plan is ready for its first tasks.')).toBeVisible();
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
        expect(route.request().postDataJSON()).toEqual({
            name: createdProject.name,
            key: createdProject.key,
            description: createdProject.description,
        });
        projects = [createdProject];
        await route.fulfill({ status: 201, json: { data: createdProject } });
    });
    const listUrl = `${projectsPath}?per_page=20`;
    await page.goto(listUrl);
    await expect(page.getByText('No projects yet.')).toBeVisible();
    await page.getByRole('link', { name: 'New project' }).click();
    const name = page.getByRole('textbox', { name: 'Project name' });
    await name.fill(`  ${createdProject.name}  `);
    const description = page.getByRole('textbox', { name: 'Description' });
    await description.fill(`  ${createdProject.description}  `);
    const release = await holdWorkspaceRequest(page, projectsApi);

    try {
        await page.getByRole('button', { name: 'Create project' }).click();
        await expect(page.getByRole('button', { name: 'Creating project…' })).toBeDisabled();
        await expect(name).toHaveAttribute('readonly');
        await expect(description).toHaveAttribute('readonly');
        await name.press('Enter');
    } finally {
        release();
    }

    await expect(page).toHaveURL(listUrl);
    const title = page.getByText('Project created', { exact: true });
    const dismiss = page.getByRole('button', { name: 'Dismiss notification' });
    await expect(title).toBeVisible();
    await dismiss.focus();
    await expect(page.getByText('Launch plan is ready for its first tasks.')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Open project' })).toHaveAttribute(
        'href',
        `${projectsPath}/${createdProject.id}/edit`,
    );
    const row = page.getByRole('row').filter({ hasText: createdProject.name });
    await expect(row.getByRole('cell', { name: createdProject.key, exact: true })).toBeVisible();
    await expect(row.getByText(createdProject.description)).toBeVisible();
    await expect(page.getByText('Showing 1–1 of 1 project')).toBeVisible();
    expect(requests).toBe(1);

    await dismiss.hover();
    await dismiss.press('Enter');
    await expect(title).toBeHidden();
    await expect(page).toHaveURL(listUrl);
    await page.reload();
    await expect(row).toBeVisible();
    await expect(title).toBeHidden();
});

test('Open project in the creation toast goes to edit and keeps the list page', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true);
    await mockWorkspaceProjects(page);
    await page.route(`**${projectsApi}`, (route) =>
        route.fulfill({ status: 201, json: { data: createdProject } }),
    );
    await page.route(`**${projectsApi}/${createdProject.id}`, (route) =>
        route.fulfill({ json: { data: createdProject } }),
    );
    const listUrl = `${projectsPath}?page=2&per_page=10`;
    await page.goto(listUrl);
    await page.getByRole('link', { name: 'New project' }).click();
    await page.getByRole('textbox', { name: 'Project name' }).fill(createdProject.name);
    await page.getByRole('button', { name: 'Create project' }).click();
    await page.getByRole('link', { name: 'Open project' }).click();
    await expect(page).toHaveURL(`${projectsPath}/${createdProject.id}/edit`);
    await expect(page.getByRole('textbox', { name: 'Project name' })).toHaveValue(
        createdProject.name,
    );
    await expect(page.getByRole('textbox', { name: 'Project key' })).toHaveValue(
        createdProject.key,
    );
    await expect(page.getByRole('textbox', { name: 'Description' })).toHaveValue(
        createdProject.description,
    );
    await page.getByRole('link', { name: 'Cancel' }).click();
    await expect(page).toHaveURL(listUrl);
    await expect(page.getByText('Showing 11–20 of 47 projects')).toBeVisible();
    await expect(page.getByText('Project created', { exact: true })).toBeHidden();
});

for (const reducedMotion of ['no-preference', 'reduce'] as const) {
    test(`Project created toast dismisses automatically with reduced motion set to ${reducedMotion}`, async ({
        page,
    }) => {
        await page.emulateMedia({ reducedMotion });
        await page.clock.install();
        await mockWorkspaceSession(page, true);
        await mockWorkspaceProjects(page);
        await page.route(`**${projectsApi}`, (route) =>
            route.fulfill({ status: 201, json: { data: createdProject } }),
        );
        await page.goto(newProjectPath);
        await page.getByRole('textbox', { name: 'Project name' }).fill(createdProject.name);
        await page.getByRole('button', { name: 'Create project' }).click();

        const toast = page.locator('.project-toast');
        const dismiss = page.getByRole('button', { name: 'Dismiss notification' });
        await dismiss.focus();
        await toast.evaluate((element) => {
            element.addEventListener(
                'animationstart',
                (event) => {
                    if (event instanceof AnimationEvent) {
                        document.documentElement.dataset['toastAnimation'] = event.animationName;
                    }
                },
                { once: true },
            );
        });
        await page.clock.pauseAt(await page.evaluate(() => Date.now() + 1_000));
        await page.clock.runFor(3_000);
        await expect(toast).toBeVisible();

        await toast.getByText('Project created', { exact: true }).hover();
        await dismiss.blur();
        await page.clock.runFor(3_000);
        await expect(toast).toBeVisible();

        await page.mouse.move(0, 0);
        await page.clock.runFor(1_999);
        await expect(toast).toBeVisible();
        await page.clock.runFor(1);
        await expect(toast).toHaveCount(0);
        await expect(page).toHaveURL(projectsPath);
        const documentRoot = page.locator('html');

        if (reducedMotion === 'reduce') {
            await expect(documentRoot).not.toHaveAttribute('data-toast-animation');
        } else {
            await expect(documentRoot).toHaveAttribute(
                'data-toast-animation',
                'project-toast-exit',
            );
        }
    });
}
