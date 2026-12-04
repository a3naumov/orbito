import { statusTones } from './status-tones';
import { Badge } from '../badge';

export function StatusBadge({ status, release = false }: { status: string; release?: boolean }) {
    const tone =
        statusTones.get(release && status === 'In progress' ? 'In progress release' : status) ??
        'slate';

    return (
        <Badge variant="secondary" className="status-badge" data-tone={tone}>
            <span />
            {status}
        </Badge>
    );
}
