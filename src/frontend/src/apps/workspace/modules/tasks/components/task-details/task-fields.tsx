import { type Task, releases } from '../../demo';
import {
    ChevronDown,
    UserRound,
    Flag,
    Rocket,
    CalendarDays,
    ClipboardList,
    Bell,
    Tag,
} from 'lucide-react';
import { StatusBadge, PriorityMark, Badge } from '@/shared/ui';
import { Person } from '@/apps/workspace/shared/workspace-ui';

export function TaskFields({ task, extended = false }: { task: Task; extended?: boolean }) {
    const release = releases.find((item) => item.id === task.release);
    const releaseLabel = release ? `${release.id} · ${release.name}` : 'Backlog';
    return (
        <dl className="task-fields">
            <div>
                <dt>
                    <ChevronDown />
                    Status
                </dt>
                <dd>
                    <StatusBadge status={task.status} />
                </dd>
            </div>
            <div>
                <dt>
                    <UserRound />
                    Assignee
                </dt>
                <dd>
                    <Person name={task.assignee} />
                </dd>
            </div>
            <div>
                <dt>
                    <Flag />
                    Priority
                </dt>
                <dd>
                    <PriorityMark priority={task.priority} />
                </dd>
            </div>
            {extended && (
                <div>
                    <dt>
                        <Rocket />
                        Release
                    </dt>
                    <dd>{releaseLabel}</dd>
                </div>
            )}
            <div>
                <dt>
                    <CalendarDays />
                    Due date
                </dt>
                <dd>{task.date}</dd>
            </div>
            {extended && (
                <>
                    <div>
                        <dt>
                            <ClipboardList />
                            Type
                        </dt>
                        <dd>{task.type}</dd>
                    </div>
                    <div>
                        <dt>
                            <Bell />
                            Reporter
                        </dt>
                        <dd>
                            <Person name="Sofia Chen" />
                        </dd>
                    </div>
                    <div>
                        <dt>
                            <Tag />
                            Labels
                        </dt>
                        <dd className="task-labels">
                            <Badge variant="secondary">permissions</Badge>
                            <Badge variant="secondary">workspace</Badge>
                        </dd>
                    </div>
                </>
            )}
        </dl>
    );
}
