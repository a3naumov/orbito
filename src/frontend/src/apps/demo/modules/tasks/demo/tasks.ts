export const statuses = ['To do', 'In progress', 'In review', 'Done'] as const;

export const priorities = ['High', 'Medium', 'Low'] as const;

export type Status = (typeof statuses)[number];

export type Priority = (typeof priorities)[number];

export const assignees = [
    'Sofia Chen',
    'Noah Park',
    'Mia Torres',
    'Ava Patel',
    'Leo Martin',
] as const;

export const releases = [
    {
        id: 'v1.8',
        name: 'Workspace sharing',
        status: 'In progress',
        date: 'Dec 11',
        done: 2,
        total: 4,
    },
    {
        id: 'v1.9',
        name: 'Search & navigation',
        status: 'Planned',
        date: 'Dec 22',
        done: 0,
        total: 4,
    },
    { id: 'v2.0', name: 'Reporting', status: 'Planned', date: 'Jan 15', done: 0, total: 3 },
] as const;

export type Release = (typeof releases)[number];

export interface Task {
    key: string;
    title: string;
    status: Status;
    priority: Priority;
    assignee: string;
    release?: Release['id'];
    date: string;
    project: string;
    type: 'Task' | 'Story' | 'Bug';
}

const atlasTasks = [
    [
        'AT-142',
        'Invite teammates by email',
        'Done',
        'High',
        'Sofia Chen',
        'v1.8',
        'Dec 04',
        'Story',
    ],
    [
        'AT-146',
        'Add project-level roles',
        'In progress',
        'High',
        'Noah Park',
        'v1.8',
        'Dec 08',
        'Task',
    ],
    ['AT-151', 'Fix expired invite links', 'Done', 'Medium', 'Mia Torres', 'v1.8', 'Dec 09', 'Bug'],
    ['AT-155', 'Audit guest access', 'In review', 'Low', 'Ava Patel', 'v1.8', 'Dec 11', 'Task'],
    [
        'AT-160',
        'Index task titles and keys',
        'In progress',
        'High',
        'Leo Martin',
        'v1.9',
        'Dec 15',
        'Story',
    ],
    [
        'AT-164',
        'Add keyboard navigation',
        'To do',
        'Medium',
        'Sofia Chen',
        'v1.9',
        'Dec 17',
        'Task',
    ],
    [
        'AT-168',
        'Keep filters when switching views',
        'To do',
        'Medium',
        'Noah Park',
        'v1.9',
        'Dec 18',
        'Task',
    ],
    ['AT-172', 'Search archived tasks', 'To do', 'Low', 'Mia Torres', 'v1.9', 'Dec 22', 'Task'],
    ['AT-176', 'Build report filters', 'To do', 'Medium', '', 'v2.0', '—', 'Task'],
    ['AT-180', 'Add a release summary export', 'To do', 'Medium', '', 'v2.0', '—', 'Task'],
    ['AT-184', 'Review report access rules', 'To do', 'Low', '', 'v2.0', '—', 'Task'],
    ['AT-188', 'Add saved views', 'To do', 'Medium', '', '', '—', 'Task'],
    ['AT-192', 'Draft bulk-edit workflow', 'To do', 'Low', '', '', '—', 'Task'],
] as const;

export const tasks: Task[] = atlasTasks.map(
    ([key, title, status, priority, assignee, release, date, type]) => ({
        key,
        title,
        status,
        priority,
        assignee,
        ...(release && { release }),
        date,
        type,
        project: 'Atlas',
    }),
);

const taskByKey = (key: string) => {
    const task = tasks.find((item) => item.key === key);

    if (!task) {
        throw new Error(`Missing demo task ${key}`);
    }

    return task;
};

export const featuredTask = taskByKey('AT-146');

export const openWork = [featuredTask, taskByKey('AT-155'), taskByKey('AT-160')];

const personalTask = (
    key: string,
    title: string,
    project: string,
    status: Status,
    priority: Priority,
    date: string,
): Task => ({
    key,
    title,
    project,
    status,
    priority,
    date,
    assignee: 'Sofia Chen',
    type: 'Task',
});

export const myTasks = [
    personalTask('BCN-24', 'Review escalation checklist', 'Beacon', 'In review', 'High', 'Dec 09'),
    personalTask(
        'STU-31',
        'Review input component states',
        'Studio',
        'In progress',
        'Medium',
        'Dec 12',
    ),
    taskByKey('AT-164'),
    personalTask('STU-34', 'Document spacing tokens', 'Studio', 'To do', 'Low', '—'),
    taskByKey('AT-142'),
];

export const description =
    'Let workspace admins assign roles to Atlas members so they can manage project permissions independently.';

export const criteria = [
    'Admins can change a member’s role.',
    'Project permissions update after a role change.',
];

export function matchesTask(task: Task, query: string) {
    return `${task.key} ${task.title}`.toLowerCase().includes(query.trim().toLowerCase());
}
