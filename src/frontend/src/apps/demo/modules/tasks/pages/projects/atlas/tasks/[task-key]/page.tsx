import { Navigate, useParams } from 'react-router';
import type { Task } from '../../../../../demo';
import { useState } from 'react';
import {
    sampleComments,
    TaskDescription,
    attachments,
    CommentBox,
    TaskFields,
} from '../../../../../components/task-details';
import {
    PageHeader,
    RowActions,
    Panel,
    PanelHeading,
    OptionMenu,
    PersonAvatar,
} from '@/apps/demo/shared/workspace-ui';
import { IconTile, Button, Badge } from '@/shared/ui';
import {
    ClipboardList,
    ChevronRight,
    Copy,
    Pencil,
    Archive,
    Paperclip,
    ExternalLink,
    List,
} from 'lucide-react';
import { copyLink } from '@/shared/lib';

export function TaskViewPage({ task, structureHref }: { task: Task; structureHref: string }) {
    const { taskKey } = useParams();
    const [comments, setComments] = useState(sampleComments);
    const [sort, setSort] = useState('Oldest first');
    const ordered = sort === 'Oldest first' ? comments : comments.toReversed();

    if (taskKey?.toUpperCase() !== task.key) {
        return <Navigate replace to={structureHref} />;
    }

    return (
        <>
            <PageHeader
                title={task.title}
                eyebrow={
                    <>
                        <IconTile icon={ClipboardList} tone="orange" />
                        <span className="task-key">{task.key}</span>
                        <ChevronRight />
                        {task.type}
                    </>
                }
                action={
                    <div className="task-view-actions">
                        <Button variant="outline" onClick={() => copyLink(window.location.href)}>
                            <Copy />
                            Copy link
                        </Button>
                        <RowActions
                            label="Task actions"
                            title={task.key}
                            subtitle={task.title}
                            actions={[
                                { label: 'Edit details', icon: Pencil },
                                { label: 'Archive task', icon: Archive, danger: true },
                            ]}
                        />
                    </div>
                }
            />
            <div className="workspace-split task-view-grid">
                <div className="panel-stack">
                    <Panel className="task-view-description">
                        <PanelHeading
                            title="Description"
                            action={
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    className="icon-button"
                                    aria-label="Edit description"
                                >
                                    <Pencil />
                                </Button>
                            }
                        />
                        <div className="panel-body">
                            <TaskDescription />
                        </div>
                    </Panel>
                    <Panel>
                        <PanelHeading
                            title="Attachments"
                            detail={<span className="count-pill">2</span>}
                            action={
                                <Button variant="outline" size="sm">
                                    <Paperclip />
                                    Add attachment
                                </Button>
                            }
                        />
                        {attachments.map(({ title, details, extension, icon, tone }) => (
                            <div className="attachment-row" key={title}>
                                <IconTile icon={icon} tone={tone} />
                                <span>
                                    <strong>{title}</strong>
                                    <small>{details}</small>
                                </span>
                                <Badge variant="secondary">{extension}</Badge>
                                <Button
                                    variant="ghost"
                                    size="icon-xs"
                                    className="icon-button"
                                    aria-label={`Open ${title}`}
                                >
                                    <ExternalLink />
                                </Button>
                            </div>
                        ))}
                    </Panel>
                    <Panel>
                        <PanelHeading
                            title="Comments"
                            detail={<span className="count-pill">{comments.length}</span>}
                            action={
                                <OptionMenu
                                    label={sort}
                                    options={['Oldest first', 'Newest first']}
                                    value={sort}
                                    onChange={setSort}
                                    icon={List}
                                />
                            }
                        />
                        {ordered.map(({ person, date, copy }, index) => (
                            <article className="comment-row" key={`${date}-${index}`}>
                                <PersonAvatar name={person} />
                                <div>
                                    <header>
                                        <strong>{person}</strong>
                                        <small>{date}</small>
                                    </header>
                                    <p>{copy}</p>
                                    <button type="button" className="comment-reply">
                                        Reply
                                    </button>
                                </div>
                            </article>
                        ))}
                        <CommentBox
                            onPost={(copy) =>
                                setComments((previous) => [
                                    ...previous,
                                    { person: 'Sofia Chen', date: 'Just now', copy },
                                ])
                            }
                        />
                    </Panel>
                </div>
                <div className="panel-stack">
                    <Panel>
                        <PanelHeading title="Details" />
                        <TaskFields task={task} extended />
                    </Panel>
                    <Panel>
                        <PanelHeading title="Dates" />
                        <dl className="task-dates">
                            <div>
                                <dt>Created</dt>
                                <dd>Dec 01</dd>
                            </div>
                            <div>
                                <dt>Updated</dt>
                                <dd>Dec 02</dd>
                            </div>
                        </dl>
                    </Panel>
                </div>
            </div>
        </>
    );
}
