import { lazy } from 'react';

export const HomePage = lazy(() => import('./page').then((page) => ({ default: page.HomePage })));
export const NotFoundPage = lazy(() =>
    import('./not-found').then((page) => ({ default: page.NotFoundPage })),
);
