import { ArrowUp, ArrowDown, Minus } from 'lucide-react';

export function PriorityMark({ priority }: { priority: string }) {
    const Icon = priority === 'High' ? ArrowUp : priority === 'Low' ? ArrowDown : Minus;

    return (
        <span className="priority-mark" data-priority={priority}>
            <Icon aria-hidden="true" />
            {priority}
        </span>
    );
}
