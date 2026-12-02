import { type Task, releases } from '../../demo';
import { useState } from 'react';
import { IconTile, SheetClose, Button, SheetTitle, SheetDescription } from '@/shared/ui';
import { ClipboardList, Pencil, Link2, Archive, X, Rocket, ExternalLink } from 'lucide-react';
import { RowActions, PersonAvatar } from '@/apps/workspace/shared/workspace-ui';
import { copyLink } from '@/shared/lib';
import { TaskFields } from './task-fields';
import { TaskDescription } from './task-description';
import { CommentBox } from './comment-box';
import { Link, useHref } from 'react-router';

export function DrawerBody({
    task,
    taskHref,
    onClose,
}: {
    task: Task;
    taskHref: string;
    onClose: () => void;
}) {
    const [comments, setComments] = useState<string[]>([]);
    const publicTaskHref = useHref(taskHref);
    const featured = task.key === 'AT-146';
    const release = releases.find((item) => item.id === task.release);
    const releaseLabel = release ? `${release.id} · ${release.name}` : task.project;

    return (
        <>
            <header className="task-drawer-header">
                <span className="drawer-key">
                    <IconTile icon={ClipboardList} tone="orange" />
                    <span className="task-key">{task.key}</span>
                </span>
                <div>
                    <RowActions
                        label={`Actions for ${task.key}`}
                        title={task.key}
                        subtitle={task.title}
                        actions={[
                            { label: 'Edit details', icon: Pencil },
                            {
                                label: 'Copy task link',
                                icon: Link2,
                                ...(featured && { onSelect: () => copyLink(publicTaskHref) }),
                            },
                            { label: 'Archive task', icon: Archive, danger: true },
                        ]}
                    />
                    <SheetClose asChild>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            className="icon-button"
                            aria-label="Close task details"
                        >
                            <X />
                        </Button>
                    </SheetClose>
                </div>
            </header>
            <div className="task-drawer-content">
                <div className="drawer-heading">
                    <SheetTitle>{task.title}</SheetTitle>
                    <SheetDescription>
                        <Rocket />
                        {releaseLabel}
                    </SheetDescription>
                </div>
                <TaskFields task={task} />
                {featured && (
                    <section className="drawer-description">
                        <h3>Description</h3>
                        <TaskDescription />
                    </section>
                )}
                <section className="drawer-comments">
                    <h3>Comments</h3>
                    {comments.map((comment, index) => (
                        <p className="drawer-comment" key={index}>
                            <PersonAvatar name="Sofia Chen" />
                            {comment}
                        </p>
                    ))}
                    <CommentBox
                        compact
                        onPost={(comment) => setComments((previous) => [...previous, comment])}
                    />
                </section>
                {featured && (
                    <Link className="panel-link drawer-full-link" to={taskHref} onClick={onClose}>
                        Open task <ExternalLink />
                    </Link>
                )}
            </div>
        </>
    );
}
