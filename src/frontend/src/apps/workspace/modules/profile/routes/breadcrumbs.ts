import type { BreadcrumbRoute } from '@/apps/workspace/shared/breadcrumbs';
import { profilePath } from './paths';

export const profileTitle = 'Profile';

export const profileBreadcrumbRoutes: BreadcrumbRoute[] = [
    {
        path: profilePath,
        items: [{ label: 'Account' }, { label: profileTitle }],
        size: 'tall',
    },
];
