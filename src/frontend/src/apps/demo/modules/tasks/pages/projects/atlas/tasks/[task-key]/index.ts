import { lazy } from 'react';

export const TaskViewPage = lazy(() =>
    import('./page').then((page) => ({ default: page.TaskViewPage })),
);
