import { lazy } from 'react';

export const ProfilePage = lazy(() =>
    import('./page').then((page) => ({ default: page.ProfilePage })),
);
