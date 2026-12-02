import { homePath } from '../modules/home';
import { authPaths } from '../modules/auth';
import { profilePath } from '../modules/profile';
import { projectPaths } from '../modules/projects';
import { settingsPaths } from '../modules/settings';
import { taskPaths } from '../modules/tasks';

export const routes = {
    landing: homePath,
    ...authPaths,
    ...projectPaths,
    ...taskPaths,
    profile: profilePath,
    task: taskPaths.details,
    settings: settingsPaths,
};
