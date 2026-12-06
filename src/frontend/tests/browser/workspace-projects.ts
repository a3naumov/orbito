import type { Page } from '@playwright/test';

const names = ['Atlas', 'Beacon', 'Studio', 'Customer research', 'Product launches'];

const projectsUrl = /\/api\/projects(?:\?|$)/;

export async function mockWorkspaceProjectFailure(page: Page, failure: number | 'offline') {
    await page.route(projectsUrl, (route) =>
        failure === 'offline'
            ? route.abort('internetdisconnected')
            : route.fulfill({ status: failure, json: {} }),
    );
}

export async function mockWorkspaceProjects(page: Page, total = 47) {
    await page.route(projectsUrl, async (route) => {
        const url = new URL(route.request().url());
        const pageNumber = Number(url.searchParams.get('page') ?? 1);
        const pageSize = Number(url.searchParams.get('per_page') ?? 20);
        const offset = (pageNumber - 1) * pageSize;
        const count = Math.max(0, Math.min(pageSize, total - offset));

        if (!(await route.request().headerValue('authorization'))?.startsWith('Bearer ')) {
            await route.fulfill({ status: 401, json: { message: 'Unauthenticated' } });

            return;
        }

        await route.fulfill({
            json: {
                data: Array.from({ length: count }, (_, index) => ({
                    id: `project-${offset + index + 1}`,
                    name: names[offset + index] ?? `Project ${offset + index + 1}`,
                    user_id: '01992380-54a3-7b10-ab3b-a27be1054cf4',
                })),
                meta: {
                    current_page: pageNumber,
                    per_page: pageSize,
                    total,
                    last_page: Math.max(1, Math.ceil(total / pageSize)),
                },
            },
        });
    });
}
