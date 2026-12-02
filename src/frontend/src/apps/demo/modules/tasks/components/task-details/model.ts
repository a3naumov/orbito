import { FileText, FileImage } from 'lucide-react';

export const attachments = [
    {
        title: 'project-role-matrix.pdf',
        details: 'Noah Park · 148 KB',
        extension: 'PDF',
        icon: FileText,
        tone: 'orange',
    },
    {
        title: 'roles-settings.png',
        details: 'Ava Patel · 862 KB',
        extension: 'PNG',
        icon: FileImage,
        tone: 'blue',
    },
];

export const sampleComments = [
    {
        person: 'Noah Park',
        date: 'Dec 02 at 10:42',
        copy: 'The role matrix is attached. I’ll use it to wire the Atlas role picker to the project permissions.',
    },
    {
        person: 'Ava Patel',
        date: 'Dec 02 at 11:18',
        copy: 'Please cover guest access when testing role changes. I’ve added the settings screenshot for reference.',
    },
];
