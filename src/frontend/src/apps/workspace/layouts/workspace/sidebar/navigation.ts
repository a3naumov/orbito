import { Box } from 'lucide-react';
import { projectsPath } from '@/apps/workspace/modules/projects';

export const sidebarNavigation = {
    label: 'Workspace',
    items: [{ label: 'Projects', to: projectsPath, icon: Box }],
} as const;
