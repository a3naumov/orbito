import { lazy } from 'react';

export const WelcomePage = lazy(() =>
    import('./page').then((module) => ({ default: module.WelcomePage })),
);
