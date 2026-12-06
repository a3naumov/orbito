import { apiClient } from '@/shared/api';
import { projectResponse } from './project-schema';
import type { ProjectDetails, ProjectResponse } from './project-schema';

export async function createProject(input: ProjectDetails) {
    const { data } = await apiClient.post<ProjectResponse>('/projects', input);

    return projectResponse.parse(data).data;
}
