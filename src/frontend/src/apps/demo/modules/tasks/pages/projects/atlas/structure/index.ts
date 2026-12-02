import { lazy } from 'react';

export const StructurePage = lazy(() =>
    import('./page').then((page) => ({ default: page.StructurePage })),
);
