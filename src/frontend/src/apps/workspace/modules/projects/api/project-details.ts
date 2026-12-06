import { apiClient } from '@/shared/api';
import { projectResponse } from './project-schema';
import type { ProjectDetails, ProjectResponse } from './project-schema';

function projectEndpoint(id: string) {
    return `/projects/${encodeURIComponent(id)}`;
}

export async function getProject(id: string, signal: AbortSignal) {
    const { data } = await apiClient.get<ProjectResponse>(projectEndpoint(id), { signal });

    return projectResponse.parse(data).data;
}

export async function updateProject(id: string, input: ProjectDetails) {
    const { data } = await apiClient.put<ProjectResponse>(projectEndpoint(id), input);

    return projectResponse.parse(data).data;
}

export async function archiveProject(id: string) {
    await apiClient.delete<void>(projectEndpoint(id));
}
