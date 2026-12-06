import { mutationOptions, queryOptions } from '@tanstack/react-query';
import { getCurrentUser, updateCurrentUser } from '../api';
import type { CurrentUser } from '../api';

const currentUserKey = ['auth', 'current-user'] as const;

export function currentUserQuery(getUser = getCurrentUser) {
    return queryOptions({
        queryKey: currentUserKey,
        queryFn: ({ signal }) => getUser(signal),
        staleTime: 0,
        retry: false,
        networkMode: 'always',
    });
}

export const updateCurrentUserMutation = mutationOptions({
    mutationFn: updateCurrentUser,
    retry: false,
    networkMode: 'always',
    onSuccess: async (user, _names, _result, { client }) => {
        if (client.getQueryData<CurrentUser>(currentUserKey)?.id !== user.id) {
            return;
        }

        await client.cancelQueries({ queryKey: currentUserKey, exact: true });
        client.setQueryData<CurrentUser>(currentUserKey, (current) =>
            current?.id === user.id ? user : current,
        );
    },
});
