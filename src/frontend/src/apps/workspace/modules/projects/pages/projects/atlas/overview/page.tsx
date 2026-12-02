import type { ReleaseSummary, TaskSummary } from '../../../../contracts';
import { ClipboardList, Folder, Check, Rocket, Plus } from 'lucide-react';
import {
    PageHeader,
    Panel,
    PanelHeading,
    PanelLink,
    Person,
} from '@/apps/workspace/shared/workspace-ui';
import { Button, IconTile, Meter, StatusBadge } from '@/shared/ui';
import { Link } from 'react-router';
import '../../../../assets/projects.css';

export function OverviewPage({
    releases,
    tasks,
    onNewTask,
    taskHref,
    onSelectTask,
    releasesHref,
    boardHref,
}: {
    releases: readonly ReleaseSummary[];
    tasks: readonly TaskSummary[];
    onNewTask: () => void;
    taskHref: string;
    onSelectTask: (key: string) => void;
    releasesHref: string;
    boardHref: string;
}) {
    const metrics = [
        { label: 'Total tasks', value: 13, icon: ClipboardList, tone: 'slate' },
        { label: 'Open tasks', value: 11, icon: Folder, tone: 'orange' },
        { label: 'Completed', value: 2, icon: Check, tone: 'slate' },
        { label: 'Releases', value: 3, icon: Rocket, tone: 'slate' },
    ];

    return (
        <>
            <PageHeader
                title="Overview"
                description="Atlas · Product development and release planning"
                action={
                    <Button className="primary-action" onClick={onNewTask}>
                        <Plus />
                        New task
                    </Button>
                }
            />
            <div className="overview-metrics">
                {metrics.map(({ label, value, icon, tone }) => (
                    <div className="overview-metric panel" key={label}>
                        <IconTile icon={icon} tone={tone} />
                        <div>
                            <strong>{value}</strong>
                            <p>{label}</p>
                        </div>
                    </div>
                ))}
            </div>
            <div className="workspace-split overview-grid">
                <Panel>
                    <PanelHeading
                        title="Release progress"
                        action={<PanelLink to={releasesHref}>View releases</PanelLink>}
                    />
                    <div className="overview-releases">
                        {releases.map((release) => (
                            <div
                                key={release.id}
                                className="overview-release"
                                data-featured={release.id === 'v1.8'}
                            >
                                <IconTile
                                    icon={Rocket}
                                    tone={release.id === 'v1.8' ? 'orange' : 'slate'}
                                />
                                <span className="overview-release-name">
                                    <span className="task-key">{release.id}</span>
                                    <strong>{release.name}</strong>
                                    <small>Due {release.date}</small>
                                </span>
                                <Meter done={release.done} total={release.total} />
                            </div>
                        ))}
                    </div>
                </Panel>
                <div className="panel-stack">
                    <Panel>
                        <PanelHeading
                            title="Open work"
                            action={<PanelLink to={boardHref}>Open board</PanelLink>}
                        />
                        {tasks.map(({ key, title, status }) => (
                            <div className="overview-task" key={key}>
                                <IconTile icon={ClipboardList} tone="blue" />
                                {key === 'AT-146' ? (
                                    <Link to={taskHref}>
                                        <strong>{title}</strong>
                                        <small className="task-key">{key}</small>
                                    </Link>
                                ) : (
                                    <button type="button" onClick={() => onSelectTask(key)}>
                                        <strong>{title}</strong>
                                        <small className="task-key">{key}</small>
                                    </button>
                                )}
                                <StatusBadge status={status} />
                            </div>
                        ))}
                    </Panel>
                    <Panel>
                        <PanelHeading title="Project details" />
                        <div className="overview-lead">
                            <span>Project lead</span>
                            <Person name="Sofia Chen" />
                        </div>
                    </Panel>
                </div>
            </div>
        </>
    );
}
