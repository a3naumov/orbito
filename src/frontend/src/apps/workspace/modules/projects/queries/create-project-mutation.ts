import { mutationOptions } from '@tanstack/react-query';
import { createProject } from '../api';
import { projectsListKey } from './projects-query';

export const createProjectMutation = mutationOptions({
    mutationFn: createProject,
    networkMode: 'always',
    retry: false,
    onSuccess: (_project, _input, _result, { client }) => {
        void client.invalidateQueries({ queryKey: projectsListKey });
    },
});
