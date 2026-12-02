import { createElement } from 'react';
import type { RouteObject } from 'react-router';
import {
    GeneralSettingsPage,
    MembersSettingsPage,
    TaskTypesSettingsPage,
    WorkflowSettingsPage,
} from '../pages';

const general = '/projects/atlas/settings';

export const settingsPaths = {
    general,
    members: `${general}/members`,
    workflow: `${general}/workflow`,
    taskTypes: `${general}/task-types`,
};

export function createSettingsRoutes(): RouteObject[] {
    const links = settingsPaths;

    return [
        { path: links.general, element: createElement(GeneralSettingsPage, { links }) },
        { path: links.members, element: createElement(MembersSettingsPage, { links }) },
        { path: links.workflow, element: createElement(WorkflowSettingsPage, { links }) },
        { path: links.taskTypes, element: createElement(TaskTypesSettingsPage, { links }) },
    ];
}
