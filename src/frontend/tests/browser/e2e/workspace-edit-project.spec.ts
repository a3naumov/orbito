import { expect, test } from '@playwright/test';
import {
    atlasProject,
    beaconProject,
    editAtlasUrl,
    mockEditableProjects,
} from '../workspace-project-editing';
import { holdWorkspaceRequest, mockWorkspaceSession } from '../workspace-session';

const projectsUrl = '/workspace/projects';
const atlasApi = `/api/projects/${atlasProject.id}`;

test('Edit project redirects guests before requesting the project', async ({ page }) => {
    await mockWorkspaceSession(page);
    let reads = 0;
    page.on('request', (request) => {
        if (new URL(request.url()).pathname === atlasApi) {
            reads++;
        }
    });
    await page.goto(editAtlasUrl);
    await expect(page).toHaveURL('/workspace/sign-in');
    await expect(page.getByRole('heading', { name: 'Welcome back' })).toBeVisible();
    expect(reads).toBe(0);
});

test('Clicking a project opens its edit form and keeps the list page on return', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true);
    await mockEditableProjects(page, [beaconProject, atlasProject]);
    const listUrl = `${projectsUrl}?page=2&per_page=1`;
    await page.goto(listUrl);
    const atlasLink = page.getByRole('link', { name: /^Atlas\b/ });
    const release = await holdWorkspaceRequest(page, atlasApi);
    const breadcrumbs = page.getByRole('navigation', { name: 'Breadcrumb' });
    const allProjects = breadcrumbs.getByRole('link', { name: 'All projects' });
    await atlasLink.click();
    await expect(page).toHaveURL(editAtlasUrl);

    try {
        await expect(page.getByRole('status')).toHaveText('Loading project…');
        await expect(breadcrumbs.locator('[aria-current="page"]')).toHaveText('Edit project');
        await expect(allProjects).toHaveAttribute('href', listUrl);
    } finally {
        release();
    }

    await expect(page.getByRole('textbox', { name: 'Project name' })).toHaveValue('Atlas');
    await allProjects.click();
    await expect(page).toHaveURL(listUrl);
    await expect(atlasLink).toBeVisible();
});

test('Project actions open the edit form and saving refreshes the list', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    await mockEditableProjects(page, [beaconProject, atlasProject]);
    const listUrl = `${projectsUrl}?page=2&per_page=1`;
    await page.goto(listUrl);
    await page.getByRole('button', { name: 'Actions for Atlas' }).press('Enter');
    const menu = page.getByRole('menu');
    await expect(menu.getByRole('menuitem')).toHaveText(['Edit project', 'Archive project']);
    await menu.getByRole('menuitem', { name: 'Edit project' }).click();
    await expect(page).toHaveURL(editAtlasUrl);
    const name = page.getByRole('textbox', { name: 'Project name' });
    const submit = page.getByRole('button', { name: 'Save changes' });
    await expect(name).toHaveValue('Atlas');
    await expect(submit).toBeDisabled();
    await name.fill('  Atlas Roadmap  ');
    const requestPromise = page.waitForRequest(
        (request) => request.method() === 'PUT' && new URL(request.url()).pathname === atlasApi,
    );
    const release = await holdWorkspaceRequest(page, atlasApi);

    try {
        await submit.click();
        const request = await requestPromise;
        expect(request.postDataJSON()).toEqual({
            name: 'Atlas Roadmap',
            key: atlasProject.key,
            description: atlasProject.description,
        });
        await expect(page.getByRole('button', { name: 'Saving changes…' })).toBeDisabled();
        await expect(name).toHaveAttribute('readonly');
    } finally {
        release();
    }

    await expect(page.getByText('Your changes to Atlas Roadmap were saved.')).toBeVisible();
    await expect(page).toHaveURL(editAtlasUrl);
    await expect(name).toHaveValue('Atlas Roadmap');
    await expect(submit).toBeDisabled();
    await page.getByRole('link', { name: 'Cancel' }).click();
    await expect(page).toHaveURL(listUrl);
    await expect(page.getByRole('row', { name: /Atlas Roadmap/ })).toBeVisible();
});

test('Edit project saves a key-only change and can clear the description', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    await mockEditableProjects(page);
    await page.goto(editAtlasUrl);
    const key = page.getByRole('textbox', { name: 'Project key' });
    const description = page.getByRole('textbox', { name: 'Description' });
    const save = page.getByRole('button', { name: 'Save changes' });
    await expect(key).toHaveValue(atlasProject.key);
    await expect(description).toHaveValue(atlasProject.description ?? '');
    await expect(save).toBeDisabled();

    await key.fill('at2');
    await save.click();
    await expect(key).toHaveValue('AT2');
    await expect(save).toBeDisabled();

    await description.fill('');
    const cleared = page.waitForRequest(
        (request) => request.method() === 'PUT' && new URL(request.url()).pathname === atlasApi,
    );
    await save.click();
    expect((await cleared).postDataJSON()).toEqual({
        name: atlasProject.name,
        key: 'AT2',
        description: null,
    });
    await expect(save).toBeDisabled();
    await page.reload();
    await expect(key).toHaveValue('AT2');
    await expect(description).toHaveValue('');
});

test('Edit project keeps the draft after a server error and allows a retry', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    await mockEditableProjects(page);
    let writes = 0;
    await page.route(`**${atlasApi}`, (route) => {
        if (route.request().method() === 'PUT') {
            writes++;

            if (writes === 1) {
                return route.fulfill({ status: 503, json: {} });
            }
        }

        return route.fallback();
    });
    await page.goto(editAtlasUrl);
    const name = page.getByRole('textbox', { name: 'Project name' });
    const key = page.getByRole('textbox', { name: 'Project key' });
    const description = page.getByRole('textbox', { name: 'Description' });
    const save = page.getByRole('button', { name: 'Save changes' });
    await name.fill('Atlas Roadmap');
    await key.fill('AR');
    await description.fill('Plan the next release.');
    await save.click();

    const alert = page.getByRole('alert');
    await expect(alert.getByText('Couldn’t save changes', { exact: true })).toBeVisible();
    await expect(alert).toContainText(
        'Your edits are still in the form. Try saving again in a moment.',
    );
    await expect(name).toHaveValue('Atlas Roadmap');
    await expect(key).toHaveValue('AR');
    await expect(description).toHaveValue('Plan the next release.');
    await save.click();

    await expect(alert).toBeHidden();
    await expect(page.getByText('Your changes to Atlas Roadmap were saved.')).toBeVisible();
    expect(writes).toBe(2);
});

test('Edit project keeps the draft and displays client and server validation', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    await mockEditableProjects(page);
    let writes = 0;
    const message = 'Choose another project name.';
    await page.route(`**${atlasApi}`, (route) => {
        if (route.request().method() === 'GET') {
            return route.fallback();
        }

        writes++;

        return route.fulfill({
            status: 422,
            json: { error: { message, details: { name: [message] } } },
        });
    });
    await page.goto(editAtlasUrl);
    const name = page.getByRole('textbox', { name: 'Project name' });
    const submit = page.getByRole('button', { name: 'Save changes' });
    await name.fill('a'.repeat(256));
    await submit.click();
    await expect(name).toHaveAccessibleDescription('Use 255 characters or fewer.');
    expect(writes).toBe(0);

    await name.fill('Atlas again');
    await submit.click();
    await expect(name).toHaveAccessibleDescription(message);
    await expect(name).toHaveValue('Atlas again');
    await expect(name).toBeFocused();
    expect(writes).toBe(1);
});

test('Archiving from the list confirms, retries on failure, and corrects the last page', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true);
    await mockEditableProjects(page, [beaconProject, atlasProject]);
    let deletes = 0;
    await page.route(`**${atlasApi}`, (route) => {
        if (route.request().method() !== 'DELETE') {
            return route.fallback();
        }

        deletes++;

        return deletes === 1 ? route.fulfill({ status: 503, json: {} }) : route.fallback();
    });
    await page.goto(`${projectsUrl}?page=2&per_page=1`);
    const actions = page.getByRole('button', { name: 'Actions for Atlas' });
    const archive = page.getByRole('menuitem', { name: 'Archive project' });
    const confirmation = page.getByRole('dialog', { name: 'Archive Atlas?' });
    const confirm = confirmation.getByRole('button', { name: 'Archive project' });
    await actions.click();
    await archive.click();
    await expect(confirmation.getByRole('button', { name: 'Cancel' })).toBeFocused();
    await expect(confirmation).toHaveAccessibleDescription(
        'Atlas will be hidden from active project lists.',
    );
    await page.keyboard.press('Escape');
    await expect(confirmation).toBeHidden();
    await expect(actions).toBeFocused();
    expect(deletes).toBe(0);

    await actions.click();
    await archive.click();
    await confirm.click();
    await expect(confirmation.getByRole('alert')).toHaveText(
        'Couldn’t archive the project. Try again.',
    );
    await expect(page.getByText('Atlas', { exact: true })).toBeVisible();
    const release = await holdWorkspaceRequest(page, atlasApi);

    try {
        await confirm.click();
        await expect(confirmation.getByRole('button', { name: 'Archiving…' })).toBeDisabled();
        await page.keyboard.press('Escape');
        await expect(confirmation).toBeVisible();
    } finally {
        release();
    }

    await expect(page.getByText('Atlas is now in the archive.')).toBeVisible();
    await expect(page).toHaveURL(`${projectsUrl}?page=1&per_page=1`);
    await expect(page.getByRole('row', { name: /Beacon/ })).toBeVisible();
    await expect(page.getByRole('row', { name: /Atlas/ })).toHaveCount(0);
    expect(deletes).toBe(2);
});

test('Archiving from edit returns to the list and the archived edit URL is unavailable', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true);
    await mockEditableProjects(page);
    await page.goto(editAtlasUrl);
    await page.getByRole('button', { name: 'Archive project' }).click();
    await page
        .getByRole('dialog', { name: 'Archive Atlas?' })
        .getByRole('button', { name: 'Archive project' })
        .click();
    await expect(page).toHaveURL(projectsUrl);
    await expect(page.getByText('Project archived', { exact: true })).toBeVisible();
    await expect(page.getByText('No projects yet.')).toBeVisible();
    await page.goto(editAtlasUrl);
    await expect(page.getByRole('heading', { name: 'Page not found' })).toBeVisible();
});
