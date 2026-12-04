import { Avatar, AvatarFallback } from '../avatar';

export function PersonAvatar({
    name,
    size = 'small',
    tone = 'slate',
}: {
    name: string;
    size?: 'small' | 'medium' | 'large';
    tone?: string;
}) {
    const initials = name
        ? name
              .split(' ')
              .slice(0, 2)
              .map((word) => word.charAt(0))
              .join('')
        : '–';

    return (
        <Avatar className={`person-avatar person-avatar-${size}`} data-tone={tone}>
            <AvatarFallback>{initials}</AvatarFallback>
        </Avatar>
    );
}
