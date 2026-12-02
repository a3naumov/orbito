import { createElement, type ComponentProps } from 'react';
import type { RouteObject } from 'react-router';
import { LandingPage } from '../pages';

export const homePath = '/';

export function createHomeRoutes(links: ComponentProps<typeof LandingPage>): RouteObject[] {
    return [{ path: homePath, element: createElement(LandingPage, links) }];
}
