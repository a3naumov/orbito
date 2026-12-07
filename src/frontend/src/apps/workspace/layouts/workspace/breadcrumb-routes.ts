import { profileBreadcrumbRoutes } from '../../modules/profile';
import { projectBreadcrumbRoutes } from '../../modules/projects';

export const breadcrumbRoutes = [...profileBreadcrumbRoutes, ...projectBreadcrumbRoutes];
