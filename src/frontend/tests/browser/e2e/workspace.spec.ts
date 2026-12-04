import { expect, test } from '@playwright/test';

test('the Workspace home renders an empty responsive shell after a reload', async ({ page }) => {
    await page.goto('/workspace');
    await expect(page).toHaveURL('/workspace/');
    await page.reload();

    const sidebar = page.locator('aside.workspace-sidebar');
    const content = page.getByRole('main');
    await expect(sidebar).toBeAttached();
    await expect(sidebar).toBeEmpty();
    await expect(content).toBeEmpty();
    await expect(page.locator('.workspace-shell')).toBeVisible();
    if (await page.evaluate(() => matchMedia('(max-width: 820px)').matches)) {
        await expect(sidebar).toBeHidden();
    } else {
        await expect(sidebar).toHaveCSS('width', '224px');
        await expect(sidebar).toHaveCSS('background-color', 'rgb(24, 27, 35)');
    }
});

test('sign-in prioritizes Email, Password, and Sign in in keyboard order', async ({
    page,
    browserName,
}) => {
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
    await page.goto('/workspace/sign-in');
    await page.getByRole('button', { name: 'Show password' }).click();
    await expect(page.getByLabel('Password', { exact: true })).toHaveAttribute('type', 'text');
    await page.getByRole('link', { name: 'Create an account' }).click();
    await expect(page).toHaveURL('/workspace/sign-up');
    await expect(page.getByLabel('Password', { exact: true })).toHaveAttribute('type', 'password');
    await expect(page.getByLabel('Full name')).toBeVisible();

    await page.getByRole('link', { name: 'Sign in', exact: true }).click();
    await expect(page).toHaveURL('/workspace/sign-in');
    await expect(page.getByLabel('Full name')).toHaveCount(0);
    await page.getByRole('link', { name: 'Back to website' }).click();
    await expect(page).toHaveURL('/');
});

for (const [path, heading, action] of [
    ['/workspace/sign-in', 'Welcome back', 'Sign in'],
    ['/workspace/sign-up', 'Create your account', 'Create account'],
] as const) {
    test(`submitting ${path} stays on the form and sends no request`, async ({ page }) => {
        await page.goto(path);
        await page.reload();
        await expect(page.getByRole('heading', { name: heading })).toBeVisible();
        if (path.endsWith('/sign-up')) await page.getByLabel('Full name').fill('Example User');
        await page.getByLabel('Email address').fill('example@example.invalid');
        await page.getByLabel('Password', { exact: true }).fill('test-password');
        await page.evaluate(() => {
            document.addEventListener(
                'submit',
                (event) => {
                    document.documentElement.dataset['submitPrevented'] = String(
                        event.defaultPrevented,
                    );
                },
                { once: true },
            );
        });

        const requests: string[] = [];
        page.on('request', (request) => requests.push(request.url()));
        await page.getByRole('button', { name: action, exact: true }).click();
        await expect(page.locator('html')).toHaveAttribute('data-submit-prevented', 'true');
        await expect(page).toHaveURL(path);
        expect(requests).toEqual([]);
    });
}
