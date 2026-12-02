export const taskViews = ['All tasks', 'Open', 'Completed'] as const;

export const displayColumns = ['Status', 'Priority', 'Assignee', 'Due date'] as const;

export type DisplayColumn = (typeof displayColumns)[number];

export const groupOptions = ['Release', 'Status', 'Assignee', 'Priority', 'None'] as const;

export type GroupOption = (typeof groupOptions)[number];
