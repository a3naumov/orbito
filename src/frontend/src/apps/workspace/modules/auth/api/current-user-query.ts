import { queryOptions } from '@tanstack/react-query';
import type { authApi } from './auth-api';

export function currentUserQuery(api: Pick<typeof authApi, 'getUser'>) {
    return queryOptions({
        queryKey: ['auth', 'current-user'],
        queryFn: ({ signal }) => api.getUser(signal),
        staleTime: 0,
        retry: false,
        networkMode: 'always',
    });
}
