import type { MenuAction } from './menu-action';
import {
    DropdownMenu,
    DropdownMenuTrigger,
    Button,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuItem,
} from '@/shared/ui';
import { Ellipsis } from 'lucide-react';

export function RowActions({
    label,
    title,
    subtitle,
    actions,
}: {
    label: string;
    title?: string;
    subtitle?: string;
    actions: MenuAction[];
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="icon-sm" className="icon-button" aria-label={label}>
                    <Ellipsis />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="workspace-menu action-menu">
                {title && (
                    <DropdownMenuLabel>
                        <strong>{title}</strong>
                        {subtitle && <small>{subtitle}</small>}
                    </DropdownMenuLabel>
                )}
                {actions.map(({ label: itemLabel, icon: Icon, onSelect, danger }) => (
                    <DropdownMenuItem key={itemLabel} data-danger={danger} onSelect={onSelect}>
                        <Icon />
                        {itemLabel}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
