import { lazy } from 'react';

export const ProfilePage = lazy(() =>
    import('./page').then((module) => ({ default: module.ProfilePage })),
);
