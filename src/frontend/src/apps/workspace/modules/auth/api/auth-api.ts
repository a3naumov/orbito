import axios from 'axios';
import { z } from 'zod';
import { apiClient, publicApiClient } from '@/shared/api';
import type { Credentials } from '../contracts';

const tokenResponse = z.object({
    access_token: z.string().min(1),
    token_type: z.literal('Bearer'),
});

const userResponse = z.object({
    data: z.object({ id: z.string().min(1), email: z.string().min(1) }),
});

type TokenResponse = z.input<typeof tokenResponse>;
type UserResponse = z.input<typeof userResponse>;

export const authApi = {
    async register(credentials: Credentials) {
        await publicApiClient.post('/users/register', credentials);
    },

    async login(credentials: Credentials): Promise<string> {
        const { data } = await publicApiClient.post<TokenResponse>('/auth/login', credentials);

        return tokenResponse.parse(data).access_token;
    },

    async refresh(): Promise<string> {
        const { data } = await publicApiClient.post<TokenResponse>('/auth/refresh');

        return tokenResponse.parse(data).access_token;
    },

    async logout(): Promise<void> {
        await publicApiClient.post('/auth/logout');
    },

    async getUser(signal: AbortSignal) {
        const { data } = await apiClient.get<UserResponse>('/users/me', { signal });

        return userResponse.parse(data).data;
    },
};

export function isUnauthorized(error: unknown) {
    return axios.isAxiosError(error) && error.response?.status === 401;
}
