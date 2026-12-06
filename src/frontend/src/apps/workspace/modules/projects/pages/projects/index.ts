import { lazy } from 'react';

export { NewProjectPage } from './new';

export const ProjectsPage = lazy(() =>
    import('./page').then((page) => ({ default: page.ProjectsPage })),
);
