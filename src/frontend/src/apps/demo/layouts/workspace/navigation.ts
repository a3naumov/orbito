import { routes } from '../../navigation';
import {
    House,
    Folder,
    ListChecks,
    LayoutDashboard,
    Waypoints,
    LayoutGrid,
    Rocket,
} from 'lucide-react';

export const globalLinks = [
    { label: 'Home', to: routes.overview, icon: House },
    { label: 'Projects', to: routes.projects, icon: Folder },
    { label: 'My tasks', to: routes.myTasks, icon: ListChecks },
];

export const projectLinks = [
    { label: 'Overview', to: routes.overview, icon: LayoutDashboard },
    { label: 'Structure', to: routes.structure, icon: Waypoints },
    { label: 'Board', to: routes.board, icon: LayoutGrid },
    { label: 'Releases', to: routes.releases, icon: Rocket },
];

export const notifications = [
    {
        person: 'Noah Park',
        title: 'Noah moved a task to In progress',
        task: 'AT-146 · Add project-level roles',
        date: '5m',
        unread: true,
    },
    {
        person: 'Ava Patel',
        title: 'Ava requested a review',
        task: 'AT-155 · Audit guest access',
        date: '1h',
        unread: true,
    },
    {
        person: 'Sofia Chen',
        title: 'Sofia completed a task',
        task: 'AT-142 · Invite teammates by email',
        date: '2h',
        unread: false,
    },
];

interface Crumb {
    label: string;
    to?: string;
}

export function getCrumbs(pathname: string): Crumb[] {
    if (pathname === routes.profile) {
        return [{ label: 'Account' }, { label: 'Profile' }];
    }

    if (pathname === routes.myTasks) {
        return [{ label: 'Workspace' }, { label: 'My tasks' }];
    }

    if (pathname === routes.projects) {
        return [{ label: 'Projects' }, { label: 'All projects' }];
    }
    const parent = [
        { label: 'Projects', to: routes.projects },
        { label: 'Atlas', to: routes.overview },
    ];

    if (pathname === routes.task) {
        return [...parent, { label: 'Structure', to: routes.structure }, { label: 'AT-146' }];
    }

    if (pathname.startsWith(routes.settings.general)) {
        return [...parent, { label: 'Settings' }];
    }

    return [
        ...parent,
        { label: projectLinks.find((link) => link.to === pathname)?.label ?? 'Overview' },
    ];
}
