import { lazy } from 'react';

export const ReleasesPage = lazy(() =>
    import('./page').then((page) => ({ default: page.ReleasesPage })),
);
