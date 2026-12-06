import { keepPreviousData, queryOptions } from '@tanstack/react-query';
import type { PaginationParams } from '@/shared/pagination';
import { listProjects } from '../api';

export const projectsListKey = ['projects', 'list'] as const;

export function projectsQuery(params: PaginationParams) {
    return queryOptions({
        queryKey: [...projectsListKey, params.page, params.pageSize],
        queryFn: ({ signal }) => listProjects(params, signal),
        placeholderData: keepPreviousData,
        retry: false,
        networkMode: 'always',
    });
}
