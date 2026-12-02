import type { PreviewTask } from '../../contracts';
import { IconTile, Meter, StatusBadge } from '@/shared/ui';
import { Rocket } from 'lucide-react';

export function ReleasePreview({ isSignIn, tasks }: { isSignIn: boolean; tasks: PreviewTask[] }) {
    return (
        <aside className="auth-preview">
            <div>
                <h2>
                    {isSignIn
                        ? 'Keep your next release in view.'
                        : 'Make the first release a team effort.'}
                </h2>
                <p>
                    {isSignIn
                        ? 'Pick up where your team left off and see what’s ready to ship.'
                        : 'Organize the work, share the context, and see what’s ready to ship.'}
                </p>
                <div className="auth-release">
                    <header>
                        <IconTile icon={Rocket} tone="orange" />
                        <div>
                            <small>ATLAS &nbsp;/&nbsp; v1.8</small>
                            <strong>Workspace sharing</strong>
                        </div>
                        <Meter done={2} total={4} />
                    </header>
                    <ul>
                        {tasks.map(({ key, title, status }) => (
                            <li key={key}>
                                <span className="task-key">{key}</span>
                                <span>{title}</span>
                                <StatusBadge status={status} />
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </aside>
    );
}
