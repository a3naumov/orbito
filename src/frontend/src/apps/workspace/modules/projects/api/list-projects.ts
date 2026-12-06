import { z } from 'zod';
import { apiClient } from '@/shared/api';
import { paginatedResponse } from '@/shared/pagination';
import type { PaginationParams } from '@/shared/pagination';

const projectsResponse = paginatedResponse(
    z.object({
        id: z.string().min(1),
        name: z.string().min(1),
        user_id: z.string().min(1),
    }),
);
type ProjectsResponse = z.input<typeof projectsResponse>;

export async function listProjects({ page, pageSize }: PaginationParams, signal: AbortSignal) {
    const { data } = await apiClient.get<ProjectsResponse>('/projects', {
        params: { page, per_page: pageSize },
        signal,
    });

    return projectsResponse.parse(data);
}
