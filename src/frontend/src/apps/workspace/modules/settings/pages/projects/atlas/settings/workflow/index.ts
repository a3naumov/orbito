import { lazy } from 'react';

export const WorkflowSettingsPage = lazy(() =>
    import('./page').then((page) => ({ default: page.WorkflowSettingsPage })),
);
