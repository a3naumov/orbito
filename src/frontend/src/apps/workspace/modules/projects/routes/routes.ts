import { createElement } from 'react';
import { Navigate, type RouteObject } from 'react-router';
import type { ProjectsIntegration } from '../contracts';
import { AllProjectsPage, OverviewPage, ReleasesPage } from '../pages';

const atlas = '/projects/atlas';

export const projectPaths = {
    projects: '/projects',
    atlas,
    overview: `${atlas}/overview`,
    releases: `${atlas}/releases`,
};

export function createProjectsRoutes(integration: ProjectsIntegration): RouteObject[] {
    const { structureHref, ...overview } = integration;

    return [
        {
            path: projectPaths.projects,
            element: createElement(AllProjectsPage, { projectHref: projectPaths.overview }),
        },
        {
            path: projectPaths.atlas,
            element: createElement(Navigate, { replace: true, to: projectPaths.overview }),
        },
        {
            path: projectPaths.overview,
            element: createElement(OverviewPage, {
                ...overview,
                releasesHref: projectPaths.releases,
            }),
        },
        {
            path: projectPaths.releases,
            element: createElement(ReleasesPage, { releases: integration.releases, structureHref }),
        },
    ];
}
