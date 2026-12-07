import { expect, test } from '@playwright/test';
import { holdWorkspaceRequest, mockWorkspaceSession } from '../workspace-session';

test('shows the application loader while restoring the session', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    const release = await holdWorkspaceRequest(page, '/api/auth/refresh');

    try {
        await page.goto('/workspace/');
        await expect(page.getByRole('status')).toHaveText('Loading Orbito…');
        await expect(page.locator('.workspace-shell')).toHaveCount(0);
    } finally {
        release();
    }

    await expect(page.locator('.workspace-shell')).toBeVisible();
    await expect(page.getByRole('status')).toHaveCount(0);
});

for (const { form, request, idle, pending } of [
    { form: 'sign-in', request: '/api/auth/login', idle: 'Sign in', pending: 'Signing in…' },
    {
        form: 'sign-up',
        request: '/api/users/register',
        idle: 'Create account',
        pending: 'Creating account…',
    },
]) {
    test(`${form} disables submission while waiting for the backend`, async ({ page }) => {
        await mockWorkspaceSession(page);
        const submissions: string[] = [];
        page.on('request', (outgoing) => {
            const path = new URL(outgoing.url()).pathname;

            if (path === request) {
                submissions.push(path);
            }
        });
        const release = await holdWorkspaceRequest(page, request);

        try {
            await page.goto(`/workspace/${form}`);
            await page.getByLabel('Email address').fill('example@example.com');
            await page.getByLabel('Password', { exact: true }).fill('test-password');

            if (form === 'sign-up') {
                await page.getByLabel('Confirm password').fill('test-password');
            }

            await page.getByRole('button', { name: idle, exact: true }).click();
            const submit = page.getByRole('button', { name: pending });
            await expect(submit).toBeDisabled();
            await expect(submit).toHaveAttribute('aria-busy', 'true');
            await expect(page.getByLabel('Email address')).not.toBeEditable();
            await expect(page.getByLabel('Password', { exact: true })).not.toBeEditable();
            await page.locator('form.auth-form').evaluate((element) => {
                if (element instanceof HTMLFormElement) {
                    element.requestSubmit();
                }
            });
        } finally {
            release();
        }

        await expect(page).toHaveURL('/workspace/');
        expect(submissions).toEqual([request]);
    });
}

test('guests are redirected to sign-in from the Workspace home', async ({ page }) => {
    await mockWorkspaceSession(page);
    await page.goto('/workspace/');
    await expect(page).toHaveURL('/workspace/sign-in');
    await expect(page.getByRole('heading', { name: 'Welcome back' })).toBeVisible();
    await expect(page.locator('.workspace-shell')).toHaveCount(0);
});

test('direct Workspace URLs use the router fallback and missing files return 404', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true);
    const missingFile = await page.request.get('/workspace/assets/missing.js', {
        headers: { Accept: 'text/html' },
    });
    expect(missingFile.status()).toBe(404);

    await page.goto('/workspace/projects/unknown/settings');
    await expect(page.getByRole('heading', { name: 'Page not found' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Go to projects' })).toHaveAttribute(
        'href',
        '/workspace/projects',
    );
    await page.getByRole('button', { name: 'Go back' }).click();
    await expect(page).toHaveURL('/workspace/');
});

test('the Workspace home restores the user and shows responsive navigation after a reload', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true);
    const userRequests: string[] = [];
    page.on('request', (request) => {
        if (new URL(request.url()).pathname === '/api/users/me') {
            userRequests.push(request.url());
        }
    });
    await page.goto('/workspace?view=account');
    await expect(page).toHaveURL('/workspace/?view=account');
    await expect(page.locator('.workspace-shell')).toBeVisible();
    await page.reload();

    const sidebar = page.locator('aside.workspace-sidebar');
    const content = page.getByRole('main');
    await expect(sidebar).toBeAttached();
    await expect(content).toBeEmpty();
    await expect(page.locator('.workspace-shell')).toBeVisible();

    if (await page.evaluate(() => matchMedia('(max-width: 820px)').matches)) {
        await expect(sidebar).toBeHidden();
        await page.getByRole('button', { name: 'Open workspace navigation' }).click();
        await expect(page.getByRole('dialog', { name: 'Workspace navigation' })).toBeVisible();
    } else {
        await expect(sidebar).toHaveCSS('width', '224px');
        await expect(sidebar).toHaveCSS('background-color', 'rgb(24, 27, 35)');
    }

    const brand = page.getByRole('link', { name: 'Orbito home' });
    await expect(brand).toHaveAttribute('href', '/workspace/');
    const account = page.getByRole('button', { name: /Example User/ });
    await account.press('Enter');
    const menu = page.getByRole('menu');
    await expect(menu.getByText('example@example.com', { exact: true })).toBeVisible();
    await expect(menu.getByRole('menuitem')).toHaveText(['Profile', 'Sign out']);
    await page.keyboard.press('Escape');
    await expect(menu).toBeHidden();
    await expect(account).toBeFocused();

    await brand.click();
    await expect(page).toHaveURL('/workspace/');
    await expect(page.getByRole('dialog', { name: 'Workspace navigation' })).toBeHidden();
    expect(userRequests).toHaveLength(2);
});

test('Workspace signs out through the API and protects the URL after a reload', async ({
    page,
    context,
}) => {
    await mockWorkspaceSession(page, true);
    const release = await holdWorkspaceRequest(page, '/api/auth/logout');
    await page.goto('/workspace/');

    if (await page.evaluate(() => matchMedia('(max-width: 820px)').matches)) {
        await page.getByRole('button', { name: 'Open workspace navigation' }).click();
    }

    await page.getByRole('button', { name: /Example User/ }).click();
    const logout = page.waitForRequest(
        (request) => new URL(request.url()).pathname === '/api/auth/logout',
    );

    try {
        await page.getByRole('menuitem', { name: 'Sign out', exact: true }).click();
        const request = await logout;
        expect(request.method()).toBe('POST');
        expect(await request.headerValue('authorization')).toBeNull();
        const pending = page.getByRole('menuitem', { name: 'Signing out…' });
        await expect(pending).toHaveAttribute('aria-disabled', 'true');
        await expect(pending).toHaveAttribute('aria-busy', 'true');
        await expect(page).toHaveURL('/workspace/');
    } finally {
        release();
    }

    await expect(page).toHaveURL('/workspace/sign-in');
    const cookies = await context.cookies();
    expect(cookies.some(({ name }) => name === 'jwt_refresh')).toBe(false);
    await page.goto('/workspace/');
    await expect(page).toHaveURL('/workspace/sign-in');
    await expect(page.getByRole('heading', { name: 'Welcome back' })).toBeVisible();
});

test('Workspace keeps the account open and retries a failed sign-out', async ({ page }) => {
    await mockWorkspaceSession(page, true);
    await page.route('**/api/auth/logout', (route) => route.fulfill({ status: 503, json: {} }), {
        times: 1,
    });
    await page.goto('/workspace/');

    if (await page.evaluate(() => matchMedia('(max-width: 820px)').matches)) {
        await page.getByRole('button', { name: 'Open workspace navigation' }).click();
    }

    await page.getByRole('button', { name: /Example User/ }).click();
    const signOut = page.getByRole('menuitem', { name: 'Sign out', exact: true });
    await signOut.click();
    await expect(page.getByRole('alert')).toHaveText('We could not sign you out. Try again.');
    await expect(page).toHaveURL('/workspace/');
    await signOut.click();
    await expect(page).toHaveURL('/workspace/sign-in');
});

test('sign-in prioritizes Email, Password, and Sign in in keyboard order', async ({
    page,
    browserName,
}) => {
    await mockWorkspaceSession(page);
    await page.goto('/workspace/sign-in');
    await expect(page.getByRole('heading', { name: 'Welcome back' })).toBeVisible();

    const email = page.getByLabel('Email address');
    const password = page.getByLabel('Password', { exact: true });
    const submit = page.getByRole('button', { name: 'Sign in', exact: true });
    // WebKit on macOS uses Option+Tab to include buttons in keyboard navigation.
    const tab = browserName === 'webkit' && process.platform === 'darwin' ? 'Alt+Tab' : 'Tab';

    for (const control of [email, password, submit]) {
        await page.keyboard.press(tab);
        await expect(control).toBeFocused();
    }

    for (const control of [password, email]) {
        await page.keyboard.press(`Shift+${tab}`);
        await expect(control).toBeFocused();
    }
});

test('Workspace switches forms, resets password visibility, and links back to Landing', async ({
    page,
}) => {
    await mockWorkspaceSession(page);
    await page.goto('/workspace/sign-in');
    await page.getByRole('button', { name: 'Show password' }).click();
    await expect(page.getByLabel('Password', { exact: true })).toHaveAttribute('type', 'text');
    await page.getByRole('link', { name: 'Create an account' }).click();
    await expect(page).toHaveURL('/workspace/sign-up');
    await expect(page.getByLabel('Password', { exact: true })).toHaveAttribute('type', 'password');
    await expect(page.getByLabel('Confirm password')).toBeVisible();

    await page.getByRole('link', { name: 'Sign in', exact: true }).click();
    await expect(page).toHaveURL('/workspace/sign-in');
    await expect(page.getByLabel('Confirm password')).toHaveCount(0);
    await page.getByRole('link', { name: 'Back to website' }).click();
    await expect(page).toHaveURL('/');
});

test('validates registration before requesting it and signs in automatically', async ({
    page,
    context,
}) => {
    await mockWorkspaceSession(page);
    await page.goto('/workspace/sign-up');
    const password = 'a long password for tests';
    const confirmation = page.getByLabel('Confirm password');
    await page.getByLabel('Email address').fill('example@example.com');
    await page.getByLabel('Password', { exact: true }).fill(password);
    await confirmation.fill('A different password');
    const requests: { path: string; data: unknown }[] = [];
    page.on('request', (request) => {
        const path = new URL(request.url()).pathname;

        if (path === '/api/users/register' || path === '/api/auth/login') {
            requests.push({ path, data: request.postDataJSON() as unknown });
        }
    });

    const submit = page.getByRole('button', { name: 'Create account' });
    await submit.click();
    await expect(confirmation).toHaveAttribute('aria-invalid', 'true');
    await expect(confirmation).toBeFocused();
    await expect(page.getByText('Passwords must match.')).toBeVisible();
    expect(requests).toEqual([]);

    await confirmation.fill(password);
    await submit.click();
    await expect(page).toHaveURL('/workspace/');
    await expect(page.locator('.workspace-shell')).toBeVisible();
    const credentials = { email: 'example@example.com', password };
    expect(requests).toEqual([
        { path: '/api/users/register', data: credentials },
        { path: '/api/auth/login', data: credentials },
    ]);

    const before = (await context.cookies()).find(({ name }) => name === 'jwt_refresh');
    expect(before).toMatchObject({ httpOnly: true, path: '/api/auth' });
    await page.reload();
    await expect(page.locator('.workspace-shell')).toBeVisible();
    const after = (await context.cookies()).find(({ name }) => name === 'jwt_refresh');
    expect(after).toBeDefined();
    expect(after?.value).not.toBe(before?.value);

    for (const path of ['/workspace/sign-in', '/workspace/sign-up']) {
        await page.goto(path);
        await expect(page).toHaveURL('/workspace/');
        await expect(page.locator('.workspace-shell')).toBeVisible();
    }
});

test('shows backend password validation on the registration field', async ({ page }) => {
    await mockWorkspaceSession(page);
    await page.route('**/api/users/register', (route) =>
        route.fulfill({
            status: 422,
            json: {
                error: {
                    code: 'validation_failed',
                    message: 'Validation failed.',
                    details: { password: ['This password has appeared in a data leak.'] },
                },
            },
        }),
    );
    await page.goto('/workspace/sign-up');
    await page.getByLabel('Email address').fill('example@example.com');
    const field = page.getByLabel('Password', { exact: true });
    await field.fill('test-password');
    await page.getByLabel('Confirm password').fill('test-password');
    await page.getByRole('button', { name: 'Create account' }).click();
    await expect(field).toHaveAccessibleDescription('This password has appeared in a data leak.');
    await expect(field).toBeFocused();
    await expect(page).toHaveURL('/workspace/sign-up');
});

test('sign-in submits credentials filled in the DOM without input events', async ({ page }) => {
    await mockWorkspaceSession(page);
    await page.goto('/workspace/sign-in');
    const login = page.waitForRequest(
        (request) => new URL(request.url()).pathname === '/api/auth/login',
    );

    for (const [label, value] of [
        ['Email address', 'example@example.com'],
        ['Password', 'test-password'],
    ] as const) {
        await page.getByLabel(label, { exact: true }).evaluate((element, inputValue) => {
            if (element instanceof HTMLInputElement) {
                element.value = inputValue;
            }
        }, value);
    }

    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    expect((await login).postDataJSON()).toEqual({
        email: 'example@example.com',
        password: 'test-password',
    });
    await expect(page).toHaveURL('/workspace/');
});

test('shows invalid credentials and opens Workspace after retrying a rejected protected request', async ({
    page,
}) => {
    await mockWorkspaceSession(page);
    await page.route(
        '**/api/auth/login',
        (route) =>
            route.fulfill({
                status: 401,
                json: { message: 'Invalid credentials.' },
            }),
        { times: 1 },
    );
    await page.goto('/workspace/sign-in');
    await page.getByLabel('Email address').fill('example@example.com');
    const field = page.getByLabel('Password', { exact: true });
    await field.fill('incorrect');
    const submit = page.getByRole('button', { name: 'Sign in', exact: true });
    await submit.click();
    await expect(page.getByRole('alert')).toHaveText('Email or password is incorrect.');
    await expect(page).toHaveURL('/workspace/sign-in');

    await page.route('**/api/users/me', (route) => route.fulfill({ status: 401, json: {} }), {
        times: 1,
    });
    const refreshed = page.waitForResponse(
        (response) => new URL(response.url()).pathname === '/api/auth/refresh' && response.ok(),
    );
    await field.fill('test-password');
    await submit.click();
    await refreshed;
    await expect(page).toHaveURL('/workspace/');
    await expect(page.locator('.workspace-shell')).toBeVisible();
});

test('preserves the email when automatic sign-in fails after registration', async ({ page }) => {
    await mockWorkspaceSession(page);
    await page.route('**/api/auth/login', (route) => route.fulfill({ status: 503, json: {} }), {
        times: 1,
    });
    await page.goto('/workspace/sign-up');
    await page.getByLabel('Email address').fill('example@example.com');
    await page.getByLabel('Password', { exact: true }).fill('test-password');
    await page.getByLabel('Confirm password').fill('test-password');
    await page.getByRole('button', { name: 'Create account' }).click();
    await expect(page).toHaveURL('/workspace/sign-in');
    await expect(page.getByText('Your account was created. Sign in to continue.')).toBeVisible();
    await expect(page.getByLabel('Email address')).toHaveValue('example@example.com');
    await expect(page.getByLabel('Password', { exact: true })).toHaveValue('');
});

test('keeps protected content hidden during a refresh outage and allows retry', async ({
    page,
}) => {
    await mockWorkspaceSession(page, true);
    await page.route('**/api/auth/refresh', (route) => route.fulfill({ status: 503, json: {} }), {
        times: 1,
    });
    await page.goto('/workspace/');
    await expect(page.getByRole('heading', { name: 'Service unavailable' })).toBeVisible();
    await expect(page.locator('.workspace-shell')).toHaveCount(0);
    await page.getByRole('button', { name: 'Try again' }).click();
    await expect(page.locator('.workspace-shell')).toBeVisible();
});
