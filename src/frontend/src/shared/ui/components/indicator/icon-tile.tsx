import { Square, type LucideIcon } from 'lucide-react';

export function IconTile({
    icon: Icon = Square,
    tone = 'slate',
}: {
    icon?: LucideIcon;
    tone?: string;
}) {
    return (
        <span className="icon-tile" data-tone={tone}>
            <Icon aria-hidden="true" />
        </span>
    );
}
