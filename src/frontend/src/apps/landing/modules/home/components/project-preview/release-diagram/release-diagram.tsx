import type { PreviewRelease } from '../../../contracts';
import { Waypoints, Box, Rocket } from 'lucide-react';
import { IconTile, Meter } from '@/shared/ui';
import './styles.css';

export function ReleaseDiagram({ releases }: { releases: readonly PreviewRelease[] }) {
    return (
        <div className="marketing-diagram">
            <header>
                <Waypoints />
                Project structure
            </header>
            <div className="diagram-project">
                <IconTile icon={Box} />
                <div>
                    <strong>Atlas</strong>
                    <small>3 releases</small>
                </div>
            </div>
            <div className="diagram-branches">
                {releases.map(({ id, name, date, done, total }) => (
                    <div key={id} className="diagram-release" data-featured={id === 'v1.8'}>
                        <div>
                            <IconTile icon={Rocket} tone={id === 'v1.8' ? 'orange' : 'slate'} />
                            <span className="task-key">{id}</span>
                            <small>{date}</small>
                        </div>
                        <strong>{name}</strong>
                        <Meter done={done} total={total} />
                    </div>
                ))}
            </div>
        </div>
    );
}
