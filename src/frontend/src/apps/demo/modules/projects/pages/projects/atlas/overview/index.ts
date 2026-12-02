import { lazy } from 'react';

export const OverviewPage = lazy(() =>
    import('./page').then((page) => ({ default: page.OverviewPage })),
);
