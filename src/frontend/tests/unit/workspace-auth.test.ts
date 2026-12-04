import { AxiosError } from 'axios';
import type { AxiosAdapter } from 'axios';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { readAuthErrors } from '@/apps/workspace/modules/auth/api';
import { signInSchema } from '@/apps/workspace/modules/auth/components/auth-page/credentials-schema';
import { createAuthSession } from '@/apps/workspace/modules/auth/session/auth-session';
import { apiClient, configureApiAuthorization, publicApiClient } from '@/shared/api';

const user = { id: '1234', email: 'example@example.com' };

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
        getUser: vi.fn<() => Promise<typeof user>>().mockResolvedValue(user),
    };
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
        const session = createAuthSession(api);
        const first = session.restore();
        expect(session.restore()).toBe(first);
        await first;
        await session.restore();
        expect(api.refresh).toHaveBeenCalledTimes(1);
        expect(api.getUser).toHaveBeenCalledExactlyOnceWith();
        expect(session.getSnapshot()).toEqual({ status: 'authenticated', user });
    });

    it('marks a rejected refresh as guest and does not retry it', async () => {
        const api = mockApi();
        api.refresh.mockRejectedValue(apiError(401));
        const session = createAuthSession(api);
        await session.restore();
        expect(session.getSnapshot()).toEqual({ status: 'guest' });
        expect(api.refresh).toHaveBeenCalledTimes(1);
        expect(api.getUser).not.toHaveBeenCalled();
    });
});

describe('Shared API authorization', () => {
    let disconnect: (() => void) | undefined;

    afterEach(() => {
        disconnect?.();
    });

    it('refreshes once for parallel 401 responses and retries both requests with the new token', async () => {
        const api = mockApi();
        const session = createAuthSession(api);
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
        const session = createAuthSession(api);
        disconnect = configureApiAuthorization(session.apiAuthorization);
        await session.signIn({ email: user.email, password: 'example-password' });
        const adapter = mockRequest(() => 401);

        await expect(apiClient.get('/tasks', { adapter })).rejects.toThrow('Unauthorized request');
        expect(api.refresh).toHaveBeenCalledTimes(1);
        expect(adapter).toHaveBeenCalledTimes(2);
        expect(session.getSnapshot()).toEqual({ status: 'guest' });
    });

    it('keeps public requests outside the Bearer and refresh flow', async () => {
        const api = mockApi();
        const session = createAuthSession(api);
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
        const session = createAuthSession(mockApi());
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
