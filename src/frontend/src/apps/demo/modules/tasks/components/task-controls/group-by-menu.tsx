import { type GroupOption, groupOptions } from './options';
import {
    DropdownMenu,
    DropdownMenuTrigger,
    Button,
    DropdownMenuContent,
    DropdownMenuItem,
} from '@/shared/ui';
import { GitFork, ChevronDown, Check } from 'lucide-react';

export function GroupByMenu({
    group,
    onChange,
}: {
    group: GroupOption;
    onChange: (group: GroupOption) => void;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="outline" className="control-button">
                    <GitFork />
                    Group: {group}
                    <ChevronDown className="chevron" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="workspace-menu group-menu">
                <div className="menu-title">Group tasks by</div>
                {groupOptions.map((option) => (
                    <DropdownMenuItem
                        key={option}
                        data-selected={group === option}
                        onSelect={() => onChange(option)}
                    >
                        {option}
                        {group === option && <Check className="ml-auto" />}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
