import type { QueryClient } from '@tanstack/react-query';
import { createStore } from 'zustand/vanilla';
import { currentUserQuery } from '@/apps/workspace/shared/current-user';
import { workspaceQueryClient } from '@/apps/workspace/shared/query';
import type { ApiAuthorization } from '@/shared/api';
import { authApi, isUnauthorized } from '../../api';
import type { Credentials } from '../../contracts';

type SessionState =
    | { status: 'checking' | 'guest' | 'authenticated' | 'expired' }
    | { status: 'unavailable'; error: unknown };

async function withRefreshCookieLock<T>(request: () => Promise<T>): Promise<T> {
    const locks = globalThis.navigator?.locks;

    return locks ? await locks.request('orbito-workspace-jwt-refresh', request) : request();
}

export function createAuthSession(api: typeof authApi, queryClient: QueryClient) {
    const store = createStore<SessionState>(() => ({ status: 'checking' }));
    const userQuery = currentUserQuery(api.getUser);
    let accessToken: string | undefined;
    let refresh: Promise<string> | undefined;
    let restoration: Promise<void> | undefined;
    let signOutRequest: Promise<void> | undefined;
    let sessionRevision = 0;

    function refreshToken() {
        if (signOutRequest) {
            return Promise.reject(new Error('Sign-out in progress.'));
        }

        refresh ??= withRefreshCookieLock(async () => {
            accessToken = await api.refresh();

            return accessToken;
        }).finally(() => {
            refresh = undefined;
        });

        return refresh;
    }

    function clearSession() {
        sessionRevision++;
        accessToken = undefined;
        queryClient.clear();
    }

    function loseSession(error: unknown, wasAuthenticated = false) {
        clearSession();
        store.setState(
            isUnauthorized(error)
                ? { status: wasAuthenticated ? 'expired' : 'guest' }
                : { status: 'unavailable', error },
            true,
        );
    }

    function restore() {
        if (restoration) {
            return restoration;
        }

        const { status } = store.getState();

        if (status !== 'checking' && status !== 'unavailable') {
            return Promise.resolve();
        }

        restoration = Promise.resolve()
            .then(async () => {
                store.setState({ status: 'checking' }, true);

                try {
                    await refreshToken();
                    await queryClient.fetchQuery(userQuery);
                    store.setState({ status: 'authenticated' }, true);
                } catch (error) {
                    loseSession(error);
                }
            })
            .finally(() => {
                restoration = undefined;
            });

        return restoration;
    }

    async function signIn(credentials: Credentials) {
        accessToken = await withRefreshCookieLock(() => api.login(credentials));
        const revision = ++sessionRevision;

        if (store.getState().status === 'authenticated') {
            store.setState({ status: 'checking' }, true);
        }

        queryClient.clear();

        try {
            await queryClient.fetchQuery(userQuery);

            if (revision === sessionRevision) {
                store.setState({ status: 'authenticated' }, true);
            }
        } catch (error) {
            if (revision === sessionRevision) {
                if (store.getState().status === 'checking') {
                    loseSession(error);
                } else {
                    clearSession();
                }
            }
            throw error;
        }
    }

    function signOut() {
        if (signOutRequest) {
            return signOutRequest;
        }

        const { status } = store.getState();

        if (status !== 'authenticated' && status !== 'unavailable') {
            return Promise.resolve();
        }

        const pendingRefresh = refresh;
        signOutRequest = Promise.resolve()
            .then(async () => {
                await pendingRefresh?.catch(() => undefined);
                await withRefreshCookieLock(async () => {
                    await api.logout();
                    clearSession();
                    store.setState({ status: 'guest' }, true);
                });
            })
            .finally(() => {
                signOutRequest = undefined;
            });

        return signOutRequest;
    }

    function acknowledgeExpiration() {
        if (store.getState().status === 'expired') {
            store.setState({ status: 'guest' }, true);
        }
    }

    return {
        store: {
            getState: store.getState,
            getInitialState: store.getInitialState,
            subscribe: store.subscribe,
        },
        restore,
        signIn,
        signOut,
        acknowledgeExpiration,
        apiAuthorization: {
            getAccessToken: () => accessToken,
            refreshAccessToken: refreshToken,
            onAuthorizationFailure: (error) => {
                if (!signOutRequest && store.getState().status === 'authenticated') {
                    loseSession(error, true);
                }
            },
        } satisfies ApiAuthorization,
    };
}

export const authSession = createAuthSession(authApi, workspaceQueryClient);
