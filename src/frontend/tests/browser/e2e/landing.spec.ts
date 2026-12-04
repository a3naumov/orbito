import { expect, test } from '@playwright/test';
import { mockWorkspaceSession } from '../workspace-session';

test('Landing opens each form as a separate Workspace document', async ({ page }) => {
    await mockWorkspaceSession(page);

    for (const [action, path, heading] of [
        ['Sign in', '/workspace/sign-in', 'Welcome back'],
        ['Get started', '/workspace/sign-up', 'Create your account'],
    ] as const) {
        await page.goto('/');
        const navigationTime = await page.evaluate(() => performance.timeOrigin);

        await page.locator('header').getByRole('link', { name: action, exact: true }).click();
        await expect(page).toHaveURL(path);
        await expect(page.getByRole('heading', { name: heading })).toBeVisible();
        expect(await page.evaluate(() => performance.timeOrigin)).not.toBe(navigationTime);
    }
});

test('section links scroll below the sticky header and remain usable on mobile', async ({
    page,
}) => {
    await page.goto('/');
    const header = page.locator('.marketing-nav');
    await expect(header).toHaveCSS('position', 'sticky');
    await expect(page.locator('html')).not.toHaveCSS('scroll-behavior', 'smooth');

    const headerNav = page.getByRole('navigation', { name: 'Product sections' });
    const navigation = (await headerNav.isVisible())
        ? headerNav
        : page.getByRole('navigation', { name: 'Footer' });
    const boardLink = navigation.getByRole('link', { name: 'Board', exact: true });

    for (const offset of [0, 240]) {
        await page.evaluate((distance) => window.scrollBy(0, distance), offset);
        await boardLink.click();
        await expect(page).toHaveURL('/#board');
        await expect
            .poll(async () => {
                const [target, sticky] = await Promise.all([
                    page.locator('#board').boundingBox(),
                    header.boundingBox(),
                ]);

                if (!target || !sticky) {
                    return Infinity;
                }

                return Math.max(Math.abs(sticky.y), Math.abs(target.y - sticky.y - sticky.height));
            })
            .toBeLessThan(2);
    }
});

test('Landing enables smooth scrolling when motion is allowed', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    await page.goto('/');
    await expect(page.locator('html')).toHaveCSS('scroll-behavior', 'smooth');
});
