import { apiClient } from '@/shared/api';
import { projectResponse } from './project-schema';
import type { ProjectResponse } from './project-schema';

export async function createProject(input: { name: string }) {
    const { data } = await apiClient.post<ProjectResponse>('/projects', input);

    return projectResponse.parse(data).data;
}
