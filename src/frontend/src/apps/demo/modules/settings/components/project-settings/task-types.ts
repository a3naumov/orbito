import { ClipboardList, Bookmark, Bug } from 'lucide-react';

export const types = [
    {
        name: 'Task',
        description: 'A piece of work with a clear outcome.',
        tone: 'slate',
        icon: ClipboardList,
    },
    {
        name: 'Story',
        description: 'A user-facing need or improvement.',
        tone: 'blue',
        icon: Bookmark,
    },
    { name: 'Bug', description: 'A problem to investigate and fix.', tone: 'orange', icon: Bug },
];
