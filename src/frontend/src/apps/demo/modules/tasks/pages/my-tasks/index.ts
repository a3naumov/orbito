import { lazy } from 'react';

export const MyTasksPage = lazy(() =>
    import('./page').then((page) => ({ default: page.MyTasksPage })),
);
