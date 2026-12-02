import type { ReactNode } from 'react';
import {
    type LucideIcon,
    Inbox,
    SquareCheck,
    Bookmark,
    Bug,
    UserRound,
    ArrowUp,
    Equal,
    ArrowDown,
} from 'lucide-react';
import { releases, statuses, assignees, priorities } from '../../demo';
import { IconTile } from '@/shared/ui';
import { PersonAvatar } from '@/apps/workspace/shared/workspace-ui';

export interface Option {
    value: string;
    label: string;
    mark: ReactNode;
    fieldValue?: string;
    hint?: string;
    fieldIcon?: LucideIcon;
}

export interface PickerProps {
    label: string;
    id: string;
    icon: LucideIcon;
    options: readonly Option[];
    initial: string;
}

export const releaseOptions: Option[] = [
    { value: 'none', label: 'No release', mark: <Inbox className="task-option-neutral-icon" /> },
    ...releases.map(({ id, name }) => ({
        value: id,
        label: name,
        fieldValue: `${id} · ${name}`,
        mark: <span className="task-option-version">{id}</span>,
    })),
];

export const taskTypeOptions: Option[] = [
    { value: 'Task', label: 'Task', mark: <IconTile icon={SquareCheck} />, fieldIcon: SquareCheck },
    {
        value: 'Story',
        label: 'Story',
        mark: <IconTile icon={Bookmark} tone="blue" />,
        fieldIcon: Bookmark,
    },
    { value: 'Bug', label: 'Bug', mark: <IconTile icon={Bug} tone="orange" />, fieldIcon: Bug },
];

export const statusOptions: Option[] = statuses.map((status) => ({
    value: status,
    label: status,
    mark: <span className="task-option-dot" data-status={status} />,
}));

export const assigneeOptions: Option[] = [
    { value: 'unassigned', label: 'Unassigned', mark: <IconTile icon={UserRound} tone="orange" /> },
    ...assignees.map((name) => ({
        value: name,
        label: name,
        mark: <PersonAvatar name={name} />,
        ...(name === 'Sofia Chen' && { hint: 'You' }),
    })),
];

const priorityIcons = { High: ArrowUp, Medium: Equal, Low: ArrowDown };

export const priorityOptions: Option[] = priorities.map((priority) => {
    const Icon = priorityIcons[priority];
    return {
        value: priority,
        label: priority,
        fieldIcon: Icon,
        mark: <Icon className="task-option-priority" data-priority={priority} />,
    };
});

export const dateDisplay = new Intl.DateTimeFormat('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
});

export const weekdayDisplay = new Intl.DateTimeFormat('en-US', { weekday: 'short' });
