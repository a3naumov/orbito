import { expect, test } from '@playwright/test';
import { atlasProject, editAtlasUrl, mockEditableProjects } from '../workspace-project-editing';
import { mockWorkspaceSession } from '../workspace-session';

test('New accounts enter the name step immediately after signup', async ({ page }) => {
    await mockWorkspaceSession(page, false, { first_name: null, last_name: null });
    await page.goto('/workspace/profile');
    await expect(page).toHaveURL('/workspace/sign-in');
    await page.goto('/workspace/sign-up');
    await page.getByLabel('Email address').fill('example@example.com');
    await page.getByLabel('Password', { exact: true }).fill('example-password');
    await page.getByLabel('Confirm password').fill('example-password');
    await page.getByRole('button', { name: 'Create account' }).click();

    await expect(page).toHaveURL('/workspace/welcome');
    await expect(page.getByRole('heading', { name: 'Welcome to Orbito' })).toBeVisible();
    await expect(page.getByLabel('First name')).toBeEmpty();
    await expect(page.getByLabel('Last name')).toBeEmpty();
});

test('Welcome saves missing names, resumes the project step and opens the created project', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true, { first_name: null, last_name: 'Chen' });
    await mockEditableProjects(page);
    let nameWrites = 0;
    let projectWrites = 0;
    await page.route('**/api/users/me', (route) => {
        if (route.request().method() === 'PATCH') {
            nameWrites++;
            expect(route.request().postDataJSON()).toEqual({
                first_name: 'Sofia',
                last_name: 'Chen',
            });

            if (nameWrites === 1) {
                return route.fulfill({ status: 503, json: {} });
            }
        }

        return route.fallback();
    });
    await page.route('**/api/projects', (route) => {
        projectWrites++;
        expect(route.request().postDataJSON()).toEqual({
            name: 'Atlas',
            key: 'AT',
            description: 'Plan releases.',
        });

        return projectWrites === 1
            ? route.fulfill({ status: 503, json: {} })
            : route.fulfill({ status: 201, json: { data: atlasProject } });
    });
    await page.goto('/workspace/projects');
    await expect(page).toHaveURL('/workspace/welcome');
    const first = page.getByLabel('First name');
    const last = page.getByLabel('Last name');
    const next = page.getByRole('button', { name: 'Continue' });
    await expect(last).toHaveValue('Chen');
    await next.click();
    await expect(first).toHaveAccessibleDescription('Enter your first name.');
    await expect(first).toBeFocused();
    expect(nameWrites).toBe(0);

    await first.fill('  Sofia  ');
    await next.click();
    await expect(page.getByRole('alert')).toContainText('Couldn’t save your name');
    await expect(first).toHaveValue('  Sofia  ');
    await next.click();
    await expect(page.getByRole('heading', { name: 'Create your first project' })).toBeVisible();
    await page.reload();
    await expect(page.getByRole('heading', { name: 'Create your first project' })).toBeVisible();

    const projectName = page.getByLabel('Project name');
    const projectKey = page.getByLabel('Project key');
    const description = page.getByLabel('Description (optional)');
    const create = page.getByRole('button', { name: 'Create project' });
    await create.click();
    await expect(projectName).toHaveAccessibleDescription('Enter a project name.');
    await expect(projectName).toBeFocused();
    await expect(projectKey).toHaveAccessibleDescription(/Enter a key\./);
    expect(projectWrites).toBe(0);
    await projectName.fill('Atlas');
    await expect(projectKey).toHaveValue('ATL');
    await projectKey.fill('AT');
    await description.fill('Plan releases.');
    await page.getByRole('button', { name: 'Back' }).click();
    await expect(first).toHaveValue('Sofia');
    await expect(last).toHaveValue('Chen');
    await next.click();
    await expect(projectName).toHaveValue('Atlas');
    await expect(projectKey).toHaveValue('AT');
    await expect(description).toHaveValue('Plan releases.');

    await create.click();
    await expect(page.getByRole('alert')).toContainText('Couldn’t create project');
    await expect(description).toHaveValue('Plan releases.');
    await create.click();
    await expect(page.getByRole('heading', { name: 'Your project is ready' })).toBeVisible();
    await expect(page.getByText('AT', { exact: true })).toBeVisible();
    await page.reload();
    await page.getByRole('button', { name: 'Open project' }).click();
    await expect(page).toHaveURL(editAtlasUrl);
    await expect(page.getByLabel('Project name')).toHaveValue('Atlas');
    expect(projectWrites).toBe(2);

    await page.goto('/workspace/welcome');
    await expect(page).toHaveURL('/workspace/');
});

test('Profile saves names and updates the account menu without reloading', async ({
    page,
    browserName,
}) => {
    await mockWorkspaceSession(page, true);
    await page.goto('/workspace/');
    await expect(page.locator('.workspace-shell')).toBeVisible();
    const breadcrumbs = page.getByRole('navigation', { name: 'Breadcrumb' });
    await expect(breadcrumbs).toHaveCount(0);
    const openNavigation = page.getByRole('button', { name: 'Open workspace navigation' });
    const mobile = await openNavigation.isVisible();

    if (mobile) {
        await openNavigation.click();
    }

    await page.getByRole('button', { name: /Example User/ }).click();
    await page.getByRole('menuitem', { name: 'Profile' }).click();
    await expect(page).toHaveURL('/workspace/profile');
    await expect(breadcrumbs.getByRole('listitem')).toHaveText(['Account', 'Profile']);
    await expect(breadcrumbs.getByRole('link')).toHaveCount(0);
    await expect(breadcrumbs.locator('[aria-current="page"]')).toHaveText('Profile');
    await expect(page.getByRole('dialog', { name: 'Workspace navigation' })).toBeHidden();
    const first = page.getByLabel('First name');
    const last = page.getByLabel('Last name');
    const email = page.getByLabel('Email', { exact: true });
    const cancel = page.getByRole('button', { name: 'Cancel' });
    const save = page.getByRole('button', { name: 'Save changes' });
    await expect(email).toBeDisabled();
    await expect(email).toHaveValue('example@example.com');
    await expect(first).toHaveValue('Example');
    await first.fill('Draft');
    await last.focus();
    const tab = browserName === 'webkit' && process.platform === 'darwin' ? 'Alt+Tab' : 'Tab';
    await page.keyboard.press(tab);
    await expect(cancel).toBeFocused();

    await email.scrollIntoViewIfNeeded();
    const position = await email.evaluate((element) => {
        const { x, y, width, height } = element.getBoundingClientRect();

        return { x: x + width / 2, y: y + height / 2 };
    });
    await page.mouse.move(position.x, position.y);
    const cursor = await page.evaluate(({ x, y }) => {
        const hovered = document.elementFromPoint(x, y);

        return hovered && getComputedStyle(hovered).cursor;
    }, position);
    expect(cursor).toBe('default');
    await page.mouse.click(position.x, position.y);
    await expect(email).not.toBeFocused();
    await cancel.click();
    await expect(first).toHaveValue('Example');

    await page.route(
        '**/api/users/me',
        (route) =>
            route.fulfill({
                status: 422,
                json: {
                    error: {
                        message: 'Validation failed.',
                        details: { last_name: ['Choose another last name.'] },
                    },
                },
            }),
        { times: 1 },
    );
    await first.fill('  Éléonore  ');
    await last.fill('O’Connor');
    await save.click();
    await expect(last).toHaveAccessibleDescription('Choose another last name.');
    await expect(last).toBeFocused();
    await expect(first).toHaveValue('  Éléonore  ');
    await save.click();
    await expect(page.getByRole('status')).toHaveText('Profile updated.');
    await expect(first).toHaveValue('Éléonore');
    await expect(save).toBeDisabled();

    if (mobile) {
        await openNavigation.click();
    }

    await page.getByRole('button', { name: /Éléonore O’Connor/ }).click();
    const account = page.getByRole('menu');
    await expect(account.getByText('Éléonore O’Connor')).toBeVisible();
    await expect(account.getByText('example@example.com')).toBeVisible();
    await expect(account.getByRole('menuitem', { name: 'Sign out' })).toBeVisible();
});
