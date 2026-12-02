import { createElement } from 'react';
import type { RouteObject } from 'react-router';
import { ProfilePage } from '../pages';

export const profilePath = '/profile';

export function createProfileRoutes(projectHref: string): RouteObject[] {
    return [{ path: profilePath, element: createElement(ProfilePage, { projectHref }) }];
}
