import { lazy } from 'react';

export const ProjectsPage = lazy(() =>
    import('./page').then((page) => ({ default: page.ProjectsPage })),
);
