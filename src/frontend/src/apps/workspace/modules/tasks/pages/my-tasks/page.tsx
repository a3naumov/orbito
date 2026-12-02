import {
    type TaskPageProps,
    type Filters,
    matchesView,
    filterTask,
    TaskTypeIcon,
} from '../../components/task-lists';
import { useState, Fragment } from 'react';
import { myTasks, matchesTask, statuses, priorities } from '../../demo';
import {
    PageHeader,
    SearchField,
    OptionMenu,
    RowActions,
} from '@/apps/workspace/shared/workspace-ui';
import { AddTaskButton, TaskTabs, TaskFilter } from '../../components/task-controls';
import { Folder, ArrowUpDown, ExternalLink, Search } from 'lucide-react';
import {
    Table,
    TableHeader,
    TableRow,
    TableHead,
    Checkbox,
    TableBody,
    TableCell,
    StatusBadge,
    PriorityMark,
} from '@/shared/ui';

export function MyTasksPage({ onNewTask, onTask }: TaskPageProps) {
    const [view, setView] = useState('All tasks');
    const [query, setQuery] = useState('');
    const [project, setProject] = useState('All projects');
    const [sort, setSort] = useState('Due date');
    const [selected, setSelected] = useState<string[]>([]);
    const [filters, setFilters] = useState<Filters>({ status: [], assignee: [], priority: [] });
    const filtered = myTasks.filter(
        (task) =>
            matchesView(task, view) &&
            matchesTask(task, query) &&
            filterTask(task, filters) &&
            (project === 'All projects' || task.project === project),
    );
    if (sort === 'Task name') filtered.sort((left, right) => left.title.localeCompare(right.title));
    const groups = [
        { title: 'Open', items: filtered.filter((task) => task.status !== 'Done') },
        { title: 'Completed', items: filtered.filter((task) => task.status === 'Done') },
    ];

    return (
        <>
            <PageHeader
                title="My tasks"
                description="Tasks assigned to Sofia Chen"
                action={<AddTaskButton onClick={onNewTask} />}
            />
            <TaskTabs view={view} onChange={setView} counts={[5, 4, 1]}>
                <div className="workspace-toolbar">
                    <SearchField
                        placeholder="Search my tasks…"
                        value={query}
                        onChange={setQuery}
                        shortcut
                    />
                    <OptionMenu
                        label={project}
                        options={['All projects', 'Atlas', 'Beacon', 'Studio']}
                        value={project}
                        onChange={setProject}
                        icon={Folder}
                    />
                    <TaskFilter
                        kind="Status"
                        options={statuses}
                        value={filters.status}
                        onChange={(status) => setFilters({ ...filters, status })}
                    />
                    <TaskFilter
                        kind="Priority"
                        options={priorities}
                        value={filters.priority}
                        onChange={(priority) => setFilters({ ...filters, priority })}
                    />
                    <div className="toolbar-end">
                        <OptionMenu
                            label={`Sort: ${sort}`}
                            options={['Due date', 'Task name']}
                            value={sort}
                            onChange={setSort}
                            icon={ArrowUpDown}
                        />
                    </div>
                </div>
                <div className="table-panel personal-table">
                    <Table aria-label="My tasks">
                        <TableHeader>
                            <TableRow>
                                <TableHead className="task-check">
                                    <Checkbox
                                        aria-label="Select all visible tasks"
                                        checked={
                                            filtered.length > 0 &&
                                            filtered.every(({ key }) => selected.includes(key))
                                        }
                                        onCheckedChange={(checked) =>
                                            setSelected(
                                                checked ? filtered.map(({ key }) => key) : [],
                                            )
                                        }
                                    />
                                </TableHead>
                                {['Task', 'Project', 'Status', 'Priority', 'Due date'].map(
                                    (label) => (
                                        <TableHead key={label}>{label}</TableHead>
                                    ),
                                )}
                                <TableHead>
                                    <span className="sr-only">Actions</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {groups
                                .filter((group) => group.items.length > 0)
                                .map(({ title, items }) => (
                                    <Fragment key={title}>
                                        <TableRow className="personal-group">
                                            <TableCell colSpan={7}>
                                                {title}
                                                <span>{items.length}</span>
                                            </TableCell>
                                        </TableRow>
                                        {items.map((task) => (
                                            <TableRow
                                                key={task.key}
                                                data-selected={selected.includes(task.key)}
                                            >
                                                <TableCell className="task-check">
                                                    <Checkbox
                                                        aria-label={`Select ${task.key}`}
                                                        checked={selected.includes(task.key)}
                                                        onCheckedChange={(checked) =>
                                                            setSelected((previous) =>
                                                                checked
                                                                    ? [...previous, task.key]
                                                                    : previous.filter(
                                                                          (key) => key !== task.key,
                                                                      ),
                                                            )
                                                        }
                                                    />
                                                </TableCell>
                                                <TableCell>
                                                    <button
                                                        className="personal-task-name"
                                                        type="button"
                                                        onClick={() => onTask(task)}
                                                    >
                                                        <TaskTypeIcon type={task.type} />
                                                        <span>
                                                            <strong>{task.title}</strong>
                                                            <small className="task-key">
                                                                {task.key}
                                                            </small>
                                                        </span>
                                                    </button>
                                                </TableCell>
                                                <TableCell>{task.project}</TableCell>
                                                <TableCell>
                                                    <StatusBadge status={task.status} />
                                                </TableCell>
                                                <TableCell>
                                                    <PriorityMark priority={task.priority} />
                                                </TableCell>
                                                <TableCell>{task.date}</TableCell>
                                                <TableCell>
                                                    <RowActions
                                                        label={`Actions for ${task.key}`}
                                                        actions={[
                                                            {
                                                                label: 'Open task',
                                                                icon: ExternalLink,
                                                                onSelect: () => onTask(task),
                                                            },
                                                        ]}
                                                    />
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </Fragment>
                                ))}
                            {!filtered.length && (
                                <TableRow>
                                    <TableCell colSpan={7} className="empty-state">
                                        <Search /> No matching tasks
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                    <div className="table-footer">{filtered.length} tasks</div>
                </div>
            </TaskTabs>
        </>
    );
}
