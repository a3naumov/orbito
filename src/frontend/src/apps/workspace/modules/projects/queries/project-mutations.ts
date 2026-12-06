import { mutationOptions } from '@tanstack/react-query';
import { archiveProject, updateProject } from '../api';
import type { ProjectDetails } from '../api';
import { projectDetailsKey } from './project-details-query';
import { projectsListKey } from './projects-query';

export const updateProjectMutation = mutationOptions({
    mutationFn: ({ id, ...details }: ProjectDetails & { id: string }) => updateProject(id, details),
    networkMode: 'always',
    retry: false,
    onSuccess: async (project, { id }, _result, { client }) => {
        const queryKey = projectDetailsKey(id);
        await client.cancelQueries({ queryKey, exact: true });
        client.setQueryData(queryKey, project);
        void client.invalidateQueries({ queryKey: projectsListKey });
    },
});

export const archiveProjectMutation = mutationOptions({
    mutationFn: archiveProject,
    networkMode: 'always',
    retry: false,
    onSuccess: async (_data, id, _result, { client }) => {
        const queryKey = projectDetailsKey(id);
        await client.cancelQueries({ queryKey, exact: true });
        client.removeQueries({ queryKey, exact: true, type: 'inactive' });
        void client.invalidateQueries({ queryKey, exact: true, refetchType: 'none' });
        void client.invalidateQueries({ queryKey: projectsListKey });
    },
});
