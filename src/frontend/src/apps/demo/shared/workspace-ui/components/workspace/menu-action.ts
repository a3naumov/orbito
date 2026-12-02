import type { LucideIcon } from 'lucide-react';

export interface MenuAction {
    label: string;
    icon: LucideIcon;
    onSelect?: () => void;
    danger?: boolean;
}
