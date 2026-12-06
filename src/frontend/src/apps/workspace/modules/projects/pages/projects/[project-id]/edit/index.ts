import { lazy } from 'react';

export const EditProjectPage = lazy(() =>
    import('./page').then((page) => ({ default: page.EditProjectPage })),
);
