import {
    type TaskPageProps,
    initialGroups,
    type Filters,
    filterTask,
    releaseGroups,
    TaskTypeIcon,
} from '../../../../components/task-lists';
import { useState } from 'react';
import { tasks, matchesTask, assignees, priorities, statuses } from '../../../../demo';
import { PageHeader, SearchField, Person } from '@/apps/workspace/shared/workspace-ui';
import { AddTaskButton, TaskFilter } from '../../../../components/task-controls';
import { ListFilter, Plus, CalendarDays } from 'lucide-react';
import { StatusBadge, Button } from '@/shared/ui';

export function BoardPage({ onNewTask, onTask }: TaskPageProps) {
    const [query, setQuery] = useState('');
    const [selectedReleases, setSelectedReleases] = useState<string[]>(initialGroups);
    const [filters, setFilters] = useState<Filters>({ status: [], assignee: [], priority: [] });
    const filtered = tasks.filter(
        (task) =>
            matchesTask(task, query) &&
            filterTask(task, filters) &&
            (!selectedReleases.length || (task.release && selectedReleases.includes(task.release))),
    );
    const releaseCount = new Set(filtered.flatMap((task) => task.release ?? [])).size;

    return (
        <>
            <PageHeader
                title="Board"
                description="Atlas · Tasks by status"
                action={<AddTaskButton onClick={onNewTask} />}
            />
            <div className="workspace-toolbar board-toolbar">
                <SearchField
                    placeholder="Search tasks…"
                    value={query}
                    onChange={setQuery}
                    shortcut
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
                <TaskFilter
                    kind="Release"
                    options={releaseGroups.slice(0, 3)}
                    value={selectedReleases}
                    onChange={setSelectedReleases}
                />
                <div className="toolbar-end board-grouping">
                    <ListFilter />
                    Grouped by status
                </div>
            </div>
            <div className="board-scroll">
                <div className="kanban-board">
                    {statuses.map((status) => {
                        const columnTasks = filtered.filter((task) => task.status === status);
                        return (
                            <section key={status} className="kanban-column">
                                <div className="kanban-heading">
                                    <h2>
                                        <StatusBadge status={status} />
                                        <span>{columnTasks.length}</span>
                                    </h2>
                                    <Button
                                        variant="ghost"
                                        size="icon-xs"
                                        className="icon-button"
                                        aria-label={`Add task in ${status}`}
                                        onClick={onNewTask}
                                    >
                                        <Plus />
                                    </Button>
                                </div>
                                {columnTasks.map((task) => (
                                    <button
                                        className="kanban-card"
                                        key={task.key}
                                        type="button"
                                        onClick={() => onTask(task)}
                                    >
                                        <span className="kanban-card-top">
                                            <span>
                                                <TaskTypeIcon type={task.type} />
                                                <span className="task-key">{task.key}</span>
                                            </span>
                                            <span className="kanban-release">
                                                {task.release ?? 'Backlog'}
                                            </span>
                                        </span>
                                        <strong>{task.title}</strong>
                                        <span className="kanban-card-bottom">
                                            <span>
                                                <CalendarDays />
                                                {task.date}
                                            </span>
                                            <Person name={task.assignee} short />
                                        </span>
                                    </button>
                                ))}
                            </section>
                        );
                    })}
                </div>
            </div>
            <p className="board-summary">
                {filtered.length} tasks across {releaseCount}{' '}
                {releaseCount === 1 ? 'release' : 'releases'}
            </p>
        </>
    );
}
