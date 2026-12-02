import { PersonAvatar } from './person-avatar';

export function Person({
    name,
    short = false,
    tone = 'slate',
}: {
    name: string;
    short?: boolean;
    tone?: string;
}) {
    return (
        <span className="person">
            <PersonAvatar name={name} tone={tone} />
            <span>{short ? name.split(' ')[0] || 'Unassigned' : name || 'Unassigned'}</span>
        </span>
    );
}
