import { personTones } from './person-tones';
import type { PreviewRelease, PreviewTask } from '../../../contracts';
import {
    Orbit,
    House,
    ListChecks,
    Box,
    ChevronDown,
    LayoutDashboard,
    Waypoints,
    LayoutGrid,
    Rocket,
    ChevronRight,
    CircleHelp,
    Bell,
    Plus,
    Search,
    SlidersHorizontal,
    CalendarDays,
    Bug,
    ClipboardList,
} from 'lucide-react';
import { PersonAvatar, Meter, IconTile, StatusBadge, PriorityMark, Person } from '@/shared/ui';
import './styles.css';

export function StructurePreview({
    releases,
    tasks,
}: {
    releases: readonly PreviewRelease[];
    tasks: readonly PreviewTask[];
}) {
    return (
        <div className="marketing-structure" aria-hidden="true">
            <aside className="marketing-preview-sidebar">
                <span className="brand brand-inverted">
                    <span className="brand-icon">
                        <Orbit />
                    </span>
                    <span>orbito</span>
                </span>
                <span>
                    <House />
                    Home
                </span>
                <span>
                    <ListChecks />
                    My tasks
                </span>
                <small>PROJECT</small>
                <span className="preview-project">
                    <Box />
                    Atlas
                    <ChevronDown />
                </span>
                <span>
                    <LayoutDashboard />
                    Overview
                </span>
                <span className="preview-current">
                    <Waypoints />
                    Structure
                </span>
                <span>
                    <LayoutGrid />
                    Board
                </span>
                <span>
                    <Rocket />
                    Releases
                </span>
                <span className="preview-account">
                    <PersonAvatar name="Sofia Chen" tone="orange" />
                    Sofia Chen
                </span>
            </aside>
            <div className="marketing-preview-main">
                <div className="preview-topbar">
                    <Box />
                    Projects
                    <ChevronRight />
                    Atlas
                    <ChevronRight />
                    <strong>Structure</strong>
                    <span />
                    <CircleHelp />
                    <Bell />
                </div>
                <div className="preview-main-content">
                    <div className="preview-structure-heading">
                        <div>
                            <strong>Structure</strong>
                            <small>3 releases · 13 tasks</small>
                        </div>
                        <span>
                            <Plus />
                            New task
                        </span>
                    </div>
                    <div className="preview-filters">
                        <span>
                            <Search />
                            Search by name or key…
                        </span>
                        <span>
                            <SlidersHorizontal />
                            Status
                            <ChevronDown />
                        </span>
                        <span>
                            Assignee
                            <ChevronDown />
                        </span>
                        <span>
                            Priority
                            <ChevronDown />
                        </span>
                        <span>
                            Group: Release
                            <ChevronDown />
                        </span>
                    </div>
                    <div className="preview-table">
                        <div className="preview-table-heading">
                            <span>Task</span>
                            <span>Status</span>
                            <span>Priority</span>
                            <span>Assignee</span>
                            <span>Due date</span>
                        </div>
                        {releases.map((release) => (
                            <div key={release.id}>
                                <div
                                    className="preview-release-row"
                                    data-featured={release.id === 'v1.8'}
                                >
                                    <ChevronDown />
                                    <Rocket />
                                    <strong className="task-key">{release.id}</strong>
                                    <strong>{release.name}</strong>
                                    <span className="preview-release-date">
                                        <CalendarDays />
                                        {release.date}
                                    </span>
                                    <Meter done={release.done} total={release.total} />
                                </div>
                                {tasks
                                    .filter((task) => task.release === release.id)
                                    .map((task) => (
                                        <div className="preview-task-row" key={task.key}>
                                            <span>
                                                <IconTile
                                                    icon={
                                                        task.key === 'AT-151' ? Bug : ClipboardList
                                                    }
                                                    tone={task.key === 'AT-151' ? 'orange' : 'blue'}
                                                />
                                                <span className="task-key">{task.key}</span>
                                                <strong>{task.title}</strong>
                                            </span>
                                            <StatusBadge status={task.status} />
                                            <PriorityMark priority={task.priority} />
                                            <Person
                                                name={task.assignee}
                                                tone={personTones.get(task.assignee) ?? 'slate'}
                                            />
                                            <span>{task.date}</span>
                                        </div>
                                    ))}
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}
