import { lazy } from 'react';

export const GeneralSettingsPage = lazy(() =>
    import('./page').then((page) => ({ default: page.GeneralSettingsPage })),
);
export { MembersSettingsPage } from './members';
export { WorkflowSettingsPage } from './workflow';
export { TaskTypesSettingsPage } from './task-types';
