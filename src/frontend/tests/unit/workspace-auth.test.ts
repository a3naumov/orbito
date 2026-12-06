import { CancelledError, QueryClient } from '@tanstack/react-query';
import { AxiosError } from 'axios';
import type { AxiosAdapter } from 'axios';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { readAuthErrors } from '@/apps/workspace/modules/auth/api';
import { signInSchema } from '@/apps/workspace/modules/auth/components/auth-page/credentials-schema';
import { currentUserQuery } from '@/apps/workspace/shared/current-user';
import { createAuthSession } from '@/apps/workspace/modules/auth/session/store';
import { apiClient, configureApiAuthorization, publicApiClient } from '@/shared/api';

const user = { id: '1234', email: 'example@example.com', first_name: 'Example', last_name: 'User' };

function apiError(status: number, data?: unknown) {
    return Object.assign(new Error('Unsuccessful request'), {
        isAxiosError: true,
        response: { status, data },
    });
}

function mockApi() {
    return {
        register: vi.fn<() => Promise<void>>(),
        login: vi.fn<() => Promise<string>>().mockResolvedValue('initial-token'),
        refresh: vi.fn<() => Promise<string>>().mockResolvedValue('fresh-token'),
        logout: vi.fn<() => Promise<void>>().mockResolvedValue(undefined),
        getUser: vi.fn<(signal: AbortSignal) => Promise<typeof user>>().mockResolvedValue(user),
    };
}

function mockSession(api = mockApi()) {
    const queryClient = new QueryClient();

    return { queryClient, session: createAuthSession(api, queryClient) };
}

function mockRequest(statusFor: (authorization: unknown) => number) {
    return vi.fn<AxiosAdapter>(async (config) => {
        const status = statusFor(config.headers.get('Authorization'));
        const response = { config, status, statusText: '', headers: {}, data: user };

        if (status === 401) {
            throw new AxiosError(
                'Unauthorized request',
                AxiosError.ERR_BAD_REQUEST,
                config,
                undefined,
                response,
            );
        }

        return response;
    });
}

describe('Workspace session', () => {
    it('shares restoration across repeated mounts and preserves a verified session', async () => {
        const api = mockApi();
        const { queryClient, session } = mockSession(api);
        const first = session.restore();
        expect(session.restore()).toBe(first);
        await first;
        await session.restore();
        expect(api.refresh).toHaveBeenCalledTimes(1);
        expect(api.getUser).toHaveBeenCalledExactlyOnceWith(expect.any(AbortSignal));
        expect(session.store.getState()).toEqual({ status: 'authenticated' });
        expect(queryClient.getQueryData(currentUserQuery(api.getUser).queryKey)).toEqual(user);
    });

    it('marks a rejected refresh as guest and does not retry it', async () => {
        const api = mockApi();
        api.refresh.mockRejectedValue(apiError(401));
        const { session } = mockSession(api);
        await session.restore();
        expect(session.store.getState()).toEqual({ status: 'guest' });
        expect(api.refresh).toHaveBeenCalledTimes(1);
        expect(api.getUser).not.toHaveBeenCalled();
    });

    it('clears the previous account cache and verifies the new user on sign-in', async () => {
        const api = mockApi();
        const { queryClient, session } = mockSession(api);
        const nextUser = { ...user, id: '5678', email: 'another@example.com' };
        const userKey = currentUserQuery(api.getUser).queryKey;
        await session.signIn({ email: user.email, password: 'example-password' });
        queryClient.setQueryData(['projects'], [{ id: 'previous-account-project' }]);

        api.getUser.mockResolvedValueOnce(nextUser);
        await session.signIn({ email: nextUser.email, password: 'example-password' });

        expect(api.getUser).toHaveBeenCalledTimes(2);
        expect(queryClient.getQueryData(userKey)).toEqual(nextUser);
        expect(queryClient.getQueryData(['projects'])).toBeUndefined();
    });

    it('clears credentials and access when the next account cannot be verified', async () => {
        const api = mockApi();
        const { queryClient, session } = mockSession(api);
        await session.signIn({ email: user.email, password: 'example-password' });
        const error = apiError(503);
        api.getUser.mockRejectedValueOnce(error);

        await expect(
            session.signIn({ email: 'another@example.com', password: 'example-password' }),
        ).rejects.toThrow('Unsuccessful request');

        expect(session.store.getState()).toEqual({ status: 'unavailable', error });
        expect(session.apiAuthorization.getAccessToken()).toBeUndefined();
        expect(queryClient.getQueryData(currentUserQuery(api.getUser).queryKey)).toBeUndefined();
    });

    it('keeps the new session when its sign-in supersedes a pending user request', async () => {
        const api = mockApi();
        const { queryClient, session } = mockSession(api);
        const nextUser = { ...user, id: '5678', email: 'another@example.com' };
        api.login.mockResolvedValueOnce('first-token').mockResolvedValueOnce('second-token');
        api.getUser
            .mockImplementationOnce(
                (signal) =>
                    new Promise((_, reject) => {
                        signal.addEventListener(
                            'abort',
                            () => reject(new Error('Request aborted')),
                            { once: true },
                        );
                    }),
            )
            .mockResolvedValueOnce(nextUser);

        const firstSignIn = expect(
            session.signIn({ email: user.email, password: 'example-password' }),
        ).rejects.toBeInstanceOf(CancelledError);
        await vi.waitFor(() => expect(api.getUser).toHaveBeenCalledTimes(1));
        await session.signIn({ email: nextUser.email, password: 'example-password' });
        await firstSignIn;

        expect(session.store.getState()).toEqual({ status: 'authenticated' });
        expect(session.apiAuthorization.getAccessToken()).toBe('second-token');
        expect(queryClient.getQueryData(currentUserQuery(api.getUser).queryKey)).toEqual(nextUser);
    });

    it('shares sign-out across repeated calls and clears all session data on success', async () => {
        const api = mockApi();
        const { queryClient, session } = mockSession(api);
        await session.signIn({ email: user.email, password: 'example-password' });
        queryClient.setQueryData(['projects'], [{ id: 'private-project' }]);

        const request = session.signOut();
        expect(session.signOut()).toBe(request);
        expect(session.store.getState()).toEqual({ status: 'authenticated' });
        await request;
        await session.restore();
        expect(api.logout).toHaveBeenCalledTimes(1);
        expect(api.refresh).not.toHaveBeenCalled();
        expect(session.store.getState()).toEqual({ status: 'guest' });
        expect(session.apiAuthorization.getAccessToken()).toBeUndefined();
        expect(queryClient.getQueryCache().getAll()).toEqual([]);
    });

    it('preserves the verified session and allows retry when sign-out fails', async () => {
        const api = mockApi();
        api.logout.mockRejectedValueOnce(apiError(503));
        const { queryClient, session } = mockSession(api);
        await session.signIn({ email: user.email, password: 'example-password' });

        await expect(session.signOut()).rejects.toThrow('Unsuccessful request');
        expect(session.store.getState()).toEqual({ status: 'authenticated' });
        expect(session.apiAuthorization.getAccessToken()).toBe('initial-token');
        expect(queryClient.getQueryData(currentUserQuery(api.getUser).queryKey)).toEqual(user);

        await session.signOut();
        expect(api.logout).toHaveBeenCalledTimes(2);
        expect(session.store.getState()).toEqual({ status: 'guest' });
    });

    it('waits for the active refresh and prevents another rotation during sign-out', async () => {
        const api = mockApi();
        const { session } = mockSession(api);
        await session.signIn({ email: user.email, password: 'example-password' });

        let finishRefresh: ((token: string) => void) | undefined;
        api.refresh.mockImplementationOnce(
            () =>
                new Promise((resolve) => {
                    finishRefresh = resolve;
                }),
        );
        const refresh = session.apiAuthorization.refreshAccessToken();
        const signOut = session.signOut();

        await expect(session.apiAuthorization.refreshAccessToken()).rejects.toThrow(
            'Sign-out in progress.',
        );
        await vi.waitFor(() => expect(api.refresh).toHaveBeenCalledTimes(1));
        expect(api.logout).not.toHaveBeenCalled();

        finishRefresh?.('rotated-token');
        await expect(refresh).resolves.toBe('rotated-token');
        await signOut;
        expect(api.logout).toHaveBeenCalledTimes(1);
        expect(session.apiAuthorization.getAccessToken()).toBeUndefined();
    });
});

describe('Shared API authorization', () => {
    let disconnect: (() => void) | undefined;

    afterEach(() => {
        disconnect?.();
    });

    it('refreshes once for parallel 401 responses and retries both requests with the new token', async () => {
        const api = mockApi();
        const { session } = mockSession(api);
        disconnect = configureApiAuthorization(session.apiAuthorization);
        await session.signIn({ email: user.email, password: 'example-password' });
        const adapter = mockRequest((authorization) =>
            authorization === 'Bearer initial-token' ? 401 : 200,
        );

        const responses = await Promise.all([
            apiClient.get('/tasks', { adapter }),
            apiClient.get('/projects', { adapter }),
        ]);
        expect(responses.map(({ status }) => status)).toEqual([200, 200]);
        expect(api.refresh).toHaveBeenCalledTimes(1);
        expect(adapter.mock.calls.map(([config]) => config.headers.get('Authorization'))).toEqual([
            'Bearer initial-token',
            'Bearer initial-token',
            'Bearer fresh-token',
            'Bearer fresh-token',
        ]);
    });

    it('stops when the protected endpoint rejects the refreshed token', async () => {
        const api = mockApi();
        const { queryClient, session } = mockSession(api);
        disconnect = configureApiAuthorization(session.apiAuthorization);
        await session.signIn({ email: user.email, password: 'example-password' });
        const adapter = mockRequest(() => 401);

        await expect(apiClient.get('/tasks', { adapter })).rejects.toThrow('Unauthorized request');
        expect(api.refresh).toHaveBeenCalledTimes(1);
        expect(adapter).toHaveBeenCalledTimes(2);
        expect(session.store.getState()).toEqual({ status: 'expired' });
        expect(queryClient.getQueryData(currentUserQuery(api.getUser).queryKey)).toBeUndefined();
        await session.restore();
        expect(api.refresh).toHaveBeenCalledTimes(1);
        session.acknowledgeExpiration();
        expect(session.store.getState()).toEqual({ status: 'guest' });
    });

    it('keeps public requests outside the Bearer and refresh flow', async () => {
        const api = mockApi();
        const { session } = mockSession(api);
        disconnect = configureApiAuthorization(session.apiAuthorization);
        await session.signIn({ email: user.email, password: 'example-password' });
        const adapter = mockRequest(() => 401);

        await expect(publicApiClient.post('/auth/refresh', null, { adapter })).rejects.toThrow(
            'Unauthorized request',
        );
        expect(adapter.mock.calls[0]?.[0].headers.has('Authorization')).toBe(false);
        expect(api.refresh).not.toHaveBeenCalled();
    });

    it('rejects requests outside the local API before attaching a token', async () => {
        const { session } = mockSession();
        disconnect = configureApiAuthorization(session.apiAuthorization);
        await session.signIn({ email: user.email, password: 'example-password' });
        const adapter = mockRequest(() => 200);

        for (const url of ['https://example.com/tasks', '/../../tasks']) {
            await expect(apiClient.get(url, { adapter })).rejects.toThrow(
                'requires a relative /api URL',
            );
        }
        expect(adapter).not.toHaveBeenCalled();
    });
});

describe('Workspace backend form errors', () => {
    it('shows login field errors returned by the JWT endpoint', () => {
        const failure = apiError(422, {
            message: 'Invalid login payload.',
            errors: { email: ['Enter a valid account email.'] },
        });
        expect(readAuthErrors(failure, 'sign-in')).toEqual({
            email: 'Enter a valid account email.',
        });
    });

    it('shows a registration conflict on the email field', () => {
        const failure = apiError(409, {
            error: {
                code: 'email_already_exists',
                message: 'A user with this email already exists.',
            },
        });
        expect(readAuthErrors(failure, 'sign-up')).toEqual({
            email: 'A user with this email already exists.',
        });
    });
});

it('accepts backend-supported email characters and existing short passwords at sign-in', () => {
    const credentials = { email: 'team%test@example.com', password: 'oldpass' };
    expect(signInSchema.parse(credentials)).toEqual(credentials);
    expect(signInSchema.safeParse({ ...credentials, email: 'invalid-email' }).success).toBe(false);
});
