import { z } from 'zod';
import { apiClient } from '@/shared/api';

const currentUserResponse = z.object({
    data: z.object({
        id: z.string().min(1),
        email: z.string().min(1),
        first_name: z.string().min(1).nullable(),
        last_name: z.string().min(1).nullable(),
    }),
});

type CurrentUserResponse = z.input<typeof currentUserResponse>;
export type CurrentUser = z.output<typeof currentUserResponse>['data'];
export type UserNames = { first_name: string; last_name: string };

export async function getCurrentUser(signal: AbortSignal) {
    const { data } = await apiClient.get<CurrentUserResponse>('/users/me', { signal });

    return currentUserResponse.parse(data).data;
}

export async function updateCurrentUser(names: UserNames) {
    const { data } = await apiClient.patch<CurrentUserResponse>('/users/me', names);

    return currentUserResponse.parse(data).data;
}
