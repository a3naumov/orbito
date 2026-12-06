import type { Page } from '@playwright/test';

const userId = '01992380-54a3-7b10-ab3b-a27be1054cf4';

export const atlasProject = {
    id: '00000000-0000-4000-8000-000000000002',
    name: 'Atlas',
    user_id: userId,
};
export const beaconProject = {
    id: '00000000-0000-4000-8000-000000000001',
    name: 'Beacon',
    user_id: userId,
};
export const editAtlasUrl = `/workspace/projects/${atlasProject.id}/edit`;

export async function mockEditableProjects(page: Page, initialProjects = [atlasProject]) {
    const projects = new Map(initialProjects.map((project) => [project.id, project]));

    await page.route('**/api/projects?*', (route) => {
        const search = new URL(route.request().url()).searchParams;
        const pageNumber = Number(search.get('page') ?? 1);
        const perPage = Number(search.get('per_page') ?? 20);
        const offset = (pageNumber - 1) * perPage;

        return route.fulfill({
            json: {
                data: [...projects.values()].slice(offset, offset + perPage),
                meta: {
                    current_page: pageNumber,
                    per_page: perPage,
                    total: projects.size,
                    last_page: Math.max(1, Math.ceil(projects.size / perPage)),
                },
            },
        });
    });
    await page.route('**/api/projects/*', async (route) => {
        const request = route.request();
        const id = new URL(request.url()).pathname.split('/').at(-1) ?? '';
        const project = projects.get(id);

        if (!(await request.headerValue('authorization'))?.startsWith('Bearer ')) {
            await route.fulfill({ status: 401, json: {} });

            return;
        }

        if (request.method() === 'DELETE') {
            projects.delete(id);
            await route.fulfill({ status: 204 });

            return;
        }

        if (!project) {
            await route.fulfill({ status: 404, json: { error: { code: 'project_not_found' } } });

            return;
        }

        if (request.method() === 'PUT') {
            const body: unknown = request.postDataJSON();

            if (
                body &&
                typeof body === 'object' &&
                'name' in body &&
                typeof body.name === 'string'
            ) {
                const saved = { ...project, name: body.name };
                projects.set(id, saved);
                await route.fulfill({ json: { data: saved } });

                return;
            }
            await route.fulfill({ status: 422, json: {} });

            return;
        }

        await route.fulfill({ json: { data: project } });
    });
}
