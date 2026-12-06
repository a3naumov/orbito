import { queryOptions, skipToken } from '@tanstack/react-query';
import { getProject } from '../api';

export function projectDetailsKey(id: string | undefined) {
    return ['projects', 'detail', id] as const;
}

export function projectDetailsQuery(id: string | undefined) {
    return queryOptions({
        queryKey: projectDetailsKey(id),
        queryFn: id ? ({ signal }) => getProject(id, signal) : skipToken,
        retry: false,
        networkMode: 'always',
    });
}
