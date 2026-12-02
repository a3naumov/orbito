import { type LucideIcon, ChevronDown } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuTrigger,
    Button,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuItem,
} from '@/shared/ui';

export function OptionMenu({
    label,
    options,
    value,
    onChange,
    icon: Icon,
}: {
    label: string;
    options: readonly string[];
    value: string;
    onChange: (value: string) => void;
    icon?: LucideIcon;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="outline" className="control-button">
                    {Icon && <Icon />}
                    {label}
                    <ChevronDown className="chevron" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="workspace-menu">
                <DropdownMenuLabel>{label}</DropdownMenuLabel>
                {options.map((option) => (
                    <DropdownMenuItem
                        key={option}
                        data-selected={value === option}
                        onSelect={() => onChange(option)}
                    >
                        {option}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
