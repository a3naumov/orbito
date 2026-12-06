import { keepPreviousData, queryOptions } from '@tanstack/react-query';
import type { PaginationParams } from '@/shared/pagination';
import { listProjects } from '../api';

export function projectsQuery(params: PaginationParams) {
    return queryOptions({
        queryKey: ['projects', 'list', params.page, params.pageSize],
        queryFn: ({ signal }) => listProjects(params, signal),
        placeholderData: keepPreviousData,
        retry: false,
        networkMode: 'always',
    });
}
