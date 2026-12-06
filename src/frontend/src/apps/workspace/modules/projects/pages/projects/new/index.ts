import { lazy } from 'react';

export const NewProjectPage = lazy(() =>
    import('./page').then((page) => ({ default: page.NewProjectPage })),
);
