import { lazy } from 'react';

export const MembersSettingsPage = lazy(() =>
    import('./page').then((page) => ({ default: page.MembersSettingsPage })),
);
