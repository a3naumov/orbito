import type { BreadcrumbRoute } from '@/apps/workspace/shared/breadcrumbs';
import { editProjectRoute, newProjectPath, projectListLocation } from './paths';

export const newProjectTitle = 'New project';
export const editProjectTitle = 'Edit project';

function projectBreadcrumbs(path: string, title: string): BreadcrumbRoute {
    return {
        path,
        items: ({ location }) => [
            { label: 'All projects', to: projectListLocation(location.state), replace: true },
            { label: title },
        ],
    };
}

export const projectBreadcrumbRoutes = [
    projectBreadcrumbs(newProjectPath, newProjectTitle),
    projectBreadcrumbs(editProjectRoute, editProjectTitle),
];
