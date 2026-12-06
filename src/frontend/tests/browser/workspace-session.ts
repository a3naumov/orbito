import type { Page, Route } from '@playwright/test';
import { z } from 'zod';
import type { CurrentUser } from '@/apps/workspace/shared/current-user';

const userIdentity = { id: '01992380-54a3-7b10-ab3b-a27be1054cf4', email: 'example@example.com' };
const profileNames = z.object({ first_name: z.string(), last_name: z.string() });
const refreshCookie = 'jwt_refresh';

export async function holdWorkspaceRequest(page: Page, path: string) {
    let release: (() => void) | undefined;
    const held = new Promise<void>((resolve) => {
        release = resolve;
    });
    await page.route(
        `**${path}`,
        async (route) => {
            await held;
            await route.fallback();
        },
        { times: 1 },
    );

    return () => release?.();
}

export async function mockWorkspaceSession(
    page: Page,
    authenticated = false,
    names: Pick<CurrentUser, 'first_name' | 'last_name'> = {
        first_name: 'Example',
        last_name: 'User',
    },
) {
    let session = 0;
    let token: string | undefined;
    let user = { ...userIdentity, ...names };

    async function issueTokens(route: Route) {
        session++;
        token = `access-${session}`;
        await route.fulfill({
            headers: {
                'Set-Cookie': `${refreshCookie}=refresh-${session}; Path=/api/auth; HttpOnly; SameSite=Lax`,
            },
            json: { access_token: token, token_type: 'Bearer', expires_in: 300 },
        });
    }

    await page.route('**/api/auth/refresh', async (route) => {
        // WebKit omits Cookie from the headers exposed to route handlers.
        const cookies = await page.context().cookies(route.request().url());

        if (
            (session === 0 && authenticated) ||
            cookies.some(
                ({ name, value }) => name === refreshCookie && value === `refresh-${session}`,
            )
        ) {
            await issueTokens(route);
        } else {
            await route.fulfill({ status: 401, json: { message: 'Invalid refresh token.' } });
        }
    });
    await page.route('**/api/auth/login', issueTokens);
    await page.route('**/api/auth/logout', (route) =>
        route.fulfill({
            status: 204,
            headers: {
                'Set-Cookie': `${refreshCookie}=; Path=/api/auth; HttpOnly; SameSite=Lax; Max-Age=0`,
            },
        }),
    );
    await page.route('**/api/users/register', (route) =>
        route.fulfill({ status: 201, json: { data: user } }),
    );
    await page.route('**/api/users/me', async (route) => {
        const authorization = await route.request().headerValue('authorization');

        if (token && authorization === `Bearer ${token}`) {
            if (route.request().method() === 'PATCH') {
                const updatedNames = profileNames.parse(route.request().postDataJSON());
                user = { ...user, ...updatedNames };
            }

            await route.fulfill({ json: { data: user } });
        } else {
            await route.fulfill({ status: 401, json: { error: { code: 'unauthenticated' } } });
        }
    });
}
