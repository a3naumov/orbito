import type { ReleaseSummary } from '../contracts';

const schedule: readonly [name: string, date: string][] = [
    ['Project templates', 'Jan 29'],
    ['Notification rules', 'Feb 12'],
    ['Release notes', 'Feb 26'],
    ['Dashboard widgets', 'Mar 12'],
    ['Saved searches', 'Mar 26'],
    ['Board improvements', 'Apr 9'],
    ['Task dependencies', 'Apr 23'],
    ['Bulk editing', 'May 7'],
    ['Project activity', 'May 21'],
    ['Calendar view', 'Jun 4'],
    ['Team permissions', 'Jun 18'],
    ['Reporting exports', 'Jul 2'],
    ['Workspace settings', 'Jul 16'],
    ['Automation rules', 'Jul 30'],
];

export const additionalReleases: readonly ReleaseSummary[] = schedule.map(
    ([name, date], index) => ({
        id: `v2.${index + 1}`,
        name,
        date,
        status: 'Planned',
        done: 0,
        total: 4 + (index % 5),
    }),
);
