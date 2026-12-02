import { PersonAvatar as Avatar } from '@/shared/ui';
import { personTones } from './person-tones';

export function PersonAvatar({
    name,
    size = 'small',
}: {
    name: string;
    size?: 'small' | 'medium' | 'large';
}) {
    return <Avatar name={name} size={size} tone={personTones.get(name) ?? 'slate'} />;
}
