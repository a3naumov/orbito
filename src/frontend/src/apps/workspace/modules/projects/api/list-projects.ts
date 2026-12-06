import type { z } from 'zod';
import { apiClient } from '@/shared/api';
import { paginatedResponse } from '@/shared/pagination';
import type { PaginationParams } from '@/shared/pagination';
import { projectSchema } from './project-schema';

const projectsResponse = paginatedResponse(projectSchema);
type ProjectsResponse = z.input<typeof projectsResponse>;

export async function listProjects({ page, pageSize }: PaginationParams, signal: AbortSignal) {
    const { data } = await apiClient.get<ProjectsResponse>('/projects', {
        params: { page, per_page: pageSize },
        signal,
    });

    return projectsResponse.parse(data);
}
