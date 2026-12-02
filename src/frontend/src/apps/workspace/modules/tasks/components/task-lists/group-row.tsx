import type { TaskGroup } from './model';
import type { GroupOption } from '../task-controls';
import {
    ChevronDown,
    ChevronRight,
    Rocket,
    Folder,
    GitFork,
    CalendarDays,
    Pencil,
    Plus,
    Link,
    Archive,
} from 'lucide-react';
import { TableRow, TableCell, IconTile, StatusBadge, Meter } from '@/shared/ui';
import { RowActions } from '@/apps/workspace/shared/workspace-ui';
import { copyLink } from '@/shared/lib';

export function GroupRow({
    group,
    groupBy,
    expanded,
    columns,
    onToggle,
    onNewTask,
}: {
    group: TaskGroup;
    groupBy: GroupOption;
    expanded: boolean;
    columns: number;
    onToggle: () => void;
    onNewTask: () => void;
}) {
    const release = group.release;
    const Chevron = expanded ? ChevronDown : ChevronRight;

    return (
        <TableRow className="structure-group-row" data-featured={release?.id === 'v1.8'}>
            <TableCell colSpan={columns}>
                <div className="group-row-content">
                    <button
                        type="button"
                        className="group-title"
                        aria-expanded={expanded}
                        onClick={onToggle}
                    >
                        <Chevron />
                        <IconTile
                            icon={release ? Rocket : groupBy === 'Release' ? Folder : GitFork}
                            tone={release?.id === 'v1.8' ? 'orange' : 'slate'}
                        />
                        {release && <span className="task-key">{release.id}</span>}
                        <strong>{group.name}</strong>
                        {release && <StatusBadge status={release.status} release />}
                    </button>
                    <div className="group-summary">
                        {release ? (
                            <>
                                <span className="group-date">
                                    <CalendarDays />
                                    {release.date}
                                </span>
                                <Meter done={release.done} total={release.total} />
                            </>
                        ) : (
                            <span>
                                {group.tasks.length} {group.tasks.length === 1 ? 'task' : 'tasks'}
                            </span>
                        )}
                    </div>
                    <RowActions
                        label={`Actions for ${group.name}`}
                        title={release?.id ?? group.name}
                        {...(release && { subtitle: release.name })}
                        actions={[
                            { label: 'Edit release', icon: Pencil },
                            { label: 'Add task', icon: Plus, onSelect: onNewTask },
                            {
                                label: 'Copy release link',
                                icon: Link,
                                onSelect: () =>
                                    copyLink(`?release=${encodeURIComponent(group.id)}`),
                            },
                            { label: 'Archive release', icon: Archive, danger: true },
                        ]}
                    />
                </div>
            </TableCell>
        </TableRow>
    );
}
