import { type Task, tasks, matchesTask } from '../../demo';
import { useState, type KeyboardEvent } from 'react';
import { SearchField } from '@/apps/demo/shared/workspace-ui';
import { TaskTypeIcon } from './task-type-icon';
import { ChevronRight } from 'lucide-react';

export function TaskSearch({
    query,
    onQuery,
    onTask,
}: {
    query: string;
    onQuery: (query: string) => void;
    onTask: (task: Task) => void;
}) {
    const [focused, setFocused] = useState(false);
    const [active, setActive] = useState(0);
    const options = query.trim()
        ? tasks.filter((item) => matchesTask(item, query)).slice(0, 5)
        : [];
    const shown = focused && Boolean(query.trim());

    function openTask(task: Task) {
        setFocused(false);
        onTask(task);
    }

    function onKeyDown(event: KeyboardEvent) {
        if (!shown) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            setFocused(false);
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const direction = event.key === 'ArrowDown' ? 1 : -1;

            if (options.length) {
                setActive((index) => (index + direction + options.length) % options.length);
            }
        } else if (event.key === 'Enter' && event.target instanceof HTMLInputElement) {
            const item = options[active];

            if (item) {
                event.preventDefault();
                openTask(item);
            }
        }
    }

    return (
        <div
            className="task-search"
            onKeyDown={onKeyDown}
            onBlur={(event) => {
                if (!event.currentTarget.contains(event.relatedTarget)) {
                    setFocused(false);
                }
            }}
        >
            <SearchField
                placeholder="Search by name or key…"
                value={query}
                shortcut
                onFocus={() => setFocused(true)}
                onChange={(value) => {
                    onQuery(value);
                    setFocused(true);
                    setActive(0);
                }}
            />
            {shown && (
                <div className="task-search-results" aria-label="Matching tasks">
                    <h2>Matching tasks</h2>
                    {options.map((task, index) => (
                        <button
                            type="button"
                            key={task.key}
                            data-selected={index === active}
                            onClick={() => openTask(task)}
                        >
                            <TaskTypeIcon type={task.type} />
                            <span>
                                <strong>{task.title}</strong>
                                <small>{task.key}</small>
                            </span>
                            {index === active && <ChevronRight className="ml-auto" />}
                        </button>
                    ))}
                    {!options.length && <p className="empty-state">No matching tasks</p>}
                    <footer>
                        ↑ ↓ &nbsp; Navigate <span>↵ &nbsp; Open</span>
                    </footer>
                </div>
            )}
        </div>
    );
}
