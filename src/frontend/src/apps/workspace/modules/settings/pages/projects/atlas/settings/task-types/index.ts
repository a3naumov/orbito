import { lazy } from 'react';

export const TaskTypesSettingsPage = lazy(() =>
    import('./page').then((page) => ({ default: page.TaskTypesSettingsPage })),
);
