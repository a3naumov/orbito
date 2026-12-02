import { useState } from 'react';
import {
    Popover,
    PopoverTrigger,
    Button,
    PopoverContent,
    Checkbox,
    StatusBadge,
    PriorityMark,
} from '@/shared/ui';
import { SlidersHorizontal, ChevronDown } from 'lucide-react';
import { SearchField, Person } from '@/apps/workspace/shared/workspace-ui';

export function TaskFilter({
    kind,
    options,
    value,
    onChange,
}: {
    kind: 'Status' | 'Assignee' | 'Priority' | 'Release';
    options: readonly string[];
    value: string[];
    onChange: (value: string[]) => void;
}) {
    const [open, setOpen] = useState(false);
    const [draft, setDraft] = useState<string[]>([]);
    const [query, setQuery] = useState('');
    const label = kind === 'Release' ? value.join(', ') || 'Release' : kind;

    return (
        <Popover
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                if (next) {
                    setDraft(value);
                    setQuery('');
                }
            }}
        >
            <PopoverTrigger asChild>
                <Button
                    variant="outline"
                    className="control-button"
                    data-highlight={value.length > 0}
                >
                    <SlidersHorizontal />
                    {label}
                    <ChevronDown className="chevron" />
                </Button>
            </PopoverTrigger>
            <PopoverContent align="start" className="workspace-popover filter-popover">
                <h2>Filter by {kind.toLowerCase()}</h2>
                {kind === 'Assignee' && (
                    <SearchField
                        placeholder="Find an assignee…"
                        value={query}
                        onChange={setQuery}
                    />
                )}
                <div className="filter-choices">
                    {options
                        .filter((option) =>
                            option.toLowerCase().includes(query.trim().toLowerCase()),
                        )
                        .map((option) => (
                            <label
                                key={option}
                                className="filter-choice"
                                data-selected={draft.includes(option)}
                            >
                                <Checkbox
                                    checked={draft.includes(option)}
                                    onCheckedChange={(checked) =>
                                        setDraft((previous) =>
                                            checked
                                                ? [...previous, option]
                                                : previous.filter((item) => item !== option),
                                        )
                                    }
                                />
                                {kind === 'Status' ? (
                                    <StatusBadge status={option} />
                                ) : kind === 'Assignee' ? (
                                    <Person name={option} />
                                ) : kind === 'Priority' ? (
                                    <PriorityMark priority={option} />
                                ) : (
                                    option
                                )}
                                {option === 'Sofia Chen' && <small>You</small>}
                            </label>
                        ))}
                    {kind === 'Assignee' &&
                        !options.some((item) =>
                            item.toLowerCase().includes(query.trim().toLowerCase()),
                        ) && <p className="empty-state">No matching assignees</p>}
                </div>
                <div className="filter-footer">
                    <Button variant="ghost" size="sm" onClick={() => setDraft([])}>
                        Clear
                    </Button>
                    <Button
                        size="sm"
                        onClick={() => {
                            onChange(draft);
                            setOpen(false);
                        }}
                    >
                        Apply
                    </Button>
                </div>
            </PopoverContent>
        </Popover>
    );
}
