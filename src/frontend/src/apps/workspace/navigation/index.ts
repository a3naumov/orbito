import { authPaths } from '../modules/auth';
import { profilePath } from '../modules/profile';
import { projectPaths } from '../modules/projects';
import { settingsPaths } from '../modules/settings';
import { taskPaths } from '../modules/tasks';

export const routes = {
    landing: '/',
    ...authPaths,
    ...projectPaths,
    ...taskPaths,
    profile: profilePath,
    task: taskPaths.details,
    settings: settingsPaths,
};
