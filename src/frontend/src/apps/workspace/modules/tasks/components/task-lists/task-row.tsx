import type { Task } from '../../demo';
import type { DisplayColumn } from '../task-controls';
import { useHref, useNavigate } from 'react-router';
import { TableRow, TableCell, Checkbox, StatusBadge, PriorityMark } from '@/shared/ui';
import { TaskTypeIcon } from './task-type-icon';
import { Person, RowActions } from '@/apps/workspace/shared/workspace-ui';
import { ExternalLink, Pencil, Rocket, Link, Copy, Archive } from 'lucide-react';
import { copyLink } from '@/shared/lib';

export function TaskRow({
    task,
    columns,
    selected,
    onToggle,
    onTask,
    taskHref,
}: {
    task: Task;
    columns: readonly DisplayColumn[];
    selected: boolean;
    onToggle: () => void;
    onTask: (task: Task) => void;
    taskHref: string;
}) {
    const navigate = useNavigate();
    const publicTaskHref = useHref(taskHref);

    return (
        <TableRow
            className="structure-task-row"
            data-selected={selected}
            onClick={() => onTask(task)}
        >
            <TableCell className="task-check" onClick={(event) => event.stopPropagation()}>
                <Checkbox
                    checked={selected}
                    onCheckedChange={onToggle}
                    aria-label={`Select ${task.key}`}
                />
            </TableCell>
            <TableCell>
                <button
                    type="button"
                    className="task-name"
                    onClick={(event) => {
                        event.stopPropagation();
                        onTask(task);
                    }}
                >
                    <TaskTypeIcon type={task.type} />
                    <span className="task-key">{task.key}</span>
                    <strong>{task.title}</strong>
                </button>
            </TableCell>
            {columns.includes('Status') && (
                <TableCell>
                    <StatusBadge status={task.status} />
                </TableCell>
            )}
            {columns.includes('Priority') && (
                <TableCell>
                    <PriorityMark priority={task.priority} />
                </TableCell>
            )}
            {columns.includes('Assignee') && (
                <TableCell>
                    <Person name={task.assignee} />
                </TableCell>
            )}
            {columns.includes('Due date') && <TableCell>{task.date}</TableCell>}
            <TableCell className="task-actions" onClick={(event) => event.stopPropagation()}>
                <RowActions
                    label={`Actions for ${task.key}`}
                    title={task.key}
                    subtitle={task.title}
                    actions={[
                        {
                            label: 'Open task',
                            icon: ExternalLink,
                            onSelect: () =>
                                task.key === 'AT-146' ? void navigate(taskHref) : onTask(task),
                        },
                        { label: 'Edit details', icon: Pencil, onSelect: () => onTask(task) },
                        { label: 'Move to release', icon: Rocket },
                        {
                            label: 'Copy task link',
                            icon: Link,
                            ...(task.key === 'AT-146' && {
                                onSelect: () => copyLink(publicTaskHref),
                            }),
                        },
                        { label: 'Duplicate task', icon: Copy },
                        { label: 'Archive task', icon: Archive, danger: true },
                    ]}
                />
            </TableCell>
        </TableRow>
    );
}
