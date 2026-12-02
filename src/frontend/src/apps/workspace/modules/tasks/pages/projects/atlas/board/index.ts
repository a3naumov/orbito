import { lazy } from 'react';

export const BoardPage = lazy(() => import('./page').then((page) => ({ default: page.BoardPage })));
