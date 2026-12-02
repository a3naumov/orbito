import { CircleDashed, CircleDot, Circle, CircleCheck } from 'lucide-react';

export const workflow = [
    {
        name: 'To do',
        detail: 'Initial status',
        tone: 'slate',
        icon: CircleDashed,
        next: ['In progress'],
    },
    {
        name: 'In progress',
        detail: 'Active work',
        tone: 'blue',
        icon: CircleDot,
        next: ['To do', 'In review'],
    },
    {
        name: 'In review',
        detail: 'Review',
        tone: 'purple',
        icon: Circle,
        next: ['In progress', 'Done'],
    },
    { name: 'Done', detail: 'Completed status', tone: 'green', icon: CircleCheck, next: ['To do'] },
];
