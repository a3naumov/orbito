import { type Task, type Release, releases, statuses, priorities, assignees } from '../../demo';
import type { GroupOption } from '../task-controls';

export interface TaskPageProps {
    onNewTask: () => void;
    onTask: (task: Task) => void;
}

export interface Filters {
    status: string[];
    assignee: string[];
    priority: string[];
}

export function filterTask(task: Task, filters: Filters) {
    return (
        (!filters.status.length || filters.status.includes(task.status)) &&
        (!filters.assignee.length || filters.assignee.includes(task.assignee)) &&
        (!filters.priority.length || filters.priority.includes(task.priority))
    );
}

export function matchesView(task: Task, view: string) {
    return (
        view === 'All tasks' ||
        (view === 'Completed' ? task.status === 'Done' : task.status !== 'Done')
    );
}

export interface TaskGroup {
    id: string;
    name: string;
    tasks: Task[];
    release?: Release;
}

export const releaseGroups = [...releases.map(({ id }) => id), 'Backlog'];

export const initialGroups = releaseGroups.slice(0, 2);

export function makeGroups(filtered: Task[], group: GroupOption): TaskGroup[] {
    if (group === 'Release') {
        return [
            ...releases.map((release) => ({
                id: release.id,
                name: release.name,
                release,
                tasks: filtered.filter((task) => task.release === release.id),
            })),
            { id: 'Backlog', name: 'Backlog', tasks: filtered.filter((task) => !task.release) },
        ];
    }

    if (group === 'None') {
        return [{ id: 'all', name: '', tasks: filtered }];
    }

    if (group === 'Status') {
        return statuses.map((status) => ({
            id: status,
            name: status,
            tasks: filtered.filter((task) => task.status === status),
        }));
    }

    if (group === 'Priority') {
        return priorities.map((priority) => ({
            id: priority,
            name: priority,
            tasks: filtered.filter((task) => task.priority === priority),
        }));
    }

    return [...assignees, 'Unassigned'].map((person) => ({
        id: person,
        name: person,
        tasks: filtered.filter((task) => (task.assignee || 'Unassigned') === person),
    }));
}
