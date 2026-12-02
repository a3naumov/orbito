import {
    type TaskPageProps,
    type Filters,
    releaseGroups,
    initialGroups,
    matchesView,
    filterTask,
    makeGroups,
    TaskSearch,
    GroupRow,
    TaskRow,
} from '../../../../components/task-lists';
import { useState, Fragment } from 'react';
import {
    type GroupOption,
    type DisplayColumn,
    displayColumns,
    AddTaskButton,
    TaskTabs,
    TaskFilter,
    GroupByMenu,
    ColumnsMenu,
} from '../../../../components/task-controls';
import { tasks, matchesTask, statuses, assignees, priorities } from '../../../../demo';
import { PageHeader } from '@/apps/workspace/shared/workspace-ui';
import {
    Table,
    TableHeader,
    TableRow,
    TableHead,
    Checkbox,
    TableBody,
    TableCell,
} from '@/shared/ui';
import { ChevronDown, ChevronRight } from 'lucide-react';

export function StructurePage({
    onNewTask,
    onTask,
    taskHref,
    releaseFocus,
}: TaskPageProps & { taskHref: string; releaseFocus: string | null }) {
    const [view, setView] = useState('All tasks');
    const [query, setQuery] = useState('');
    const [filters, setFilters] = useState<Filters>({ status: [], assignee: [], priority: [] });
    const [groupBy, setGroupBy] = useState<GroupOption>('Release');
    const [columns, setColumns] = useState<DisplayColumn[]>([...displayColumns]);
    const [expanded, setExpanded] = useState(() =>
        releaseFocus && releaseGroups.includes(releaseFocus)
            ? [...new Set([...initialGroups, releaseFocus])]
            : initialGroups,
    );
    const [selected, setSelected] = useState<string[]>([]);
    const filtered = tasks.filter(
        (task) => matchesView(task, view) && filterTask(task, filters) && matchesTask(task, query),
    );
    const groups = makeGroups(filtered, groupBy).filter((group) => group.tasks.length > 0);
    const searching = Boolean(query.trim());
    const visibleTasks = groups.flatMap((group) =>
        groupBy === 'None' || expanded.includes(group.id) || searching ? group.tasks : [],
    );
    const allExpanded = groups.every((group) => expanded.includes(group.id));

    function setGroup(group: GroupOption) {
        setGroupBy(group);
        setExpanded(
            group === 'Release' ? initialGroups : makeGroups(tasks, group).map(({ id }) => id),
        );
    }

    return (
        <>
            <PageHeader
                title="Structure"
                description="3 releases · 13 tasks"
                action={<AddTaskButton onClick={onNewTask} />}
            />
            <TaskTabs view={view} onChange={setView} counts={[13, 11, 2]}>
                <div className="workspace-toolbar">
                    <TaskSearch query={query} onQuery={setQuery} onTask={onTask} />
                    <TaskFilter
                        kind="Status"
                        options={statuses}
                        value={filters.status}
                        onChange={(status) => setFilters({ ...filters, status })}
                    />
                    <TaskFilter
                        kind="Assignee"
                        options={assignees}
                        value={filters.assignee}
                        onChange={(assignee) => setFilters({ ...filters, assignee })}
                    />
                    <TaskFilter
                        kind="Priority"
                        options={priorities}
                        value={filters.priority}
                        onChange={(priority) => setFilters({ ...filters, priority })}
                    />
                    <div className="toolbar-end">
                        <GroupByMenu group={groupBy} onChange={setGroup} />
                        <ColumnsMenu visible={columns} onChange={setColumns} />
                    </div>
                </div>
                <div className="table-panel structure-table">
                    <Table aria-label="Release tasks">
                        <TableHeader>
                            <TableRow>
                                <TableHead className="task-check">
                                    <Checkbox
                                        aria-label="Select all visible tasks"
                                        checked={
                                            visibleTasks.length > 0 &&
                                            visibleTasks.every((task) =>
                                                selected.includes(task.key),
                                            )
                                        }
                                        onCheckedChange={(checked) =>
                                            setSelected(
                                                checked ? visibleTasks.map(({ key }) => key) : [],
                                            )
                                        }
                                    />
                                </TableHead>
                                <TableHead>Task</TableHead>
                                {columns.map((column) => (
                                    <TableHead
                                        key={column}
                                        className={`column-${column.toLowerCase().replace(' ', '-')}`}
                                    >
                                        {column}
                                    </TableHead>
                                ))}
                                <TableHead className="task-actions">
                                    <span className="sr-only">Actions</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {groups.map((group) => {
                                const open =
                                    groupBy === 'None' || expanded.includes(group.id) || searching;
                                return (
                                    <Fragment key={group.id}>
                                        {groupBy !== 'None' && (
                                            <GroupRow
                                                group={group}
                                                groupBy={groupBy}
                                                expanded={open}
                                                columns={columns.length + 3}
                                                onToggle={() =>
                                                    setExpanded((previous) =>
                                                        previous.includes(group.id)
                                                            ? previous.filter(
                                                                  (id) => group.id !== id,
                                                              )
                                                            : [...previous, group.id],
                                                    )
                                                }
                                                onNewTask={onNewTask}
                                            />
                                        )}
                                        {open &&
                                            group.tasks.map((task) => (
                                                <TaskRow
                                                    task={task}
                                                    key={task.key}
                                                    columns={columns}
                                                    selected={selected.includes(task.key)}
                                                    onToggle={() =>
                                                        setSelected((previous) =>
                                                            previous.includes(task.key)
                                                                ? previous.filter(
                                                                      (key) => task.key !== key,
                                                                  )
                                                                : [...previous, task.key],
                                                        )
                                                    }
                                                    onTask={onTask}
                                                    taskHref={taskHref}
                                                />
                                            ))}
                                    </Fragment>
                                );
                            })}
                            {!groups.length && (
                                <TableRow>
                                    <TableCell colSpan={columns.length + 3} className="empty-state">
                                        No matching tasks
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                    <div className="table-footer">
                        <span>
                            {visibleTasks.length} of {tasks.length} tasks visible
                        </span>
                        {groupBy !== 'None' && !searching && groups.length > 0 && (
                            <button
                                type="button"
                                onClick={() =>
                                    setExpanded(allExpanded ? [] : groups.map(({ id }) => id))
                                }
                            >
                                {allExpanded ? <ChevronDown /> : <ChevronRight />}
                                {allExpanded ? 'Collapse all' : 'Expand all'}
                            </button>
                        )}
                    </div>
                </div>
            </TaskTabs>
        </>
    );
}
