import { lazy } from 'react';

export const AllProjectsPage = lazy(() =>
    import('./page').then((page) => ({ default: page.AllProjectsPage })),
);
export * from './atlas';
