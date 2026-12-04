import { lazy } from 'react';

export const HomePage = lazy(() => import('./page').then((page) => ({ default: page.HomePage })));
