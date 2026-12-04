import type { ApiAuthorization } from '@/shared/api';
import { authApi, isUnauthorized } from '../../api';
import type { Credentials } from '../../contracts';

type User = Awaited<ReturnType<typeof authApi.getUser>>;
type Session =
    | { status: 'checking' | 'guest' | 'unavailable' }
    | { status: 'authenticated'; user: User };

function withRefreshCookieLock<T>(request: () => Promise<T>): Promise<T> {
    const locks = globalThis.navigator?.locks;

    return locks ? locks.request('orbito-workspace-jwt-refresh', request) : request();
}

export function createAuthSession(api: typeof authApi) {
    let current: Session = { status: 'checking' };
    let accessToken: string | undefined;
    let refresh: Promise<string> | undefined;
    let restoration: Promise<void> | undefined;
    const subscribers = new Set<() => void>();

    function publish(session: Session) {
        current = session;

        for (const subscriber of subscribers) {
            subscriber();
        }
    }

    function refreshToken() {
        refresh ??= withRefreshCookieLock(async () => {
            accessToken = await api.refresh();

            return accessToken;
        }).finally(() => {
            refresh = undefined;
        });

        return refresh;
    }

    function loseSession(error: unknown) {
        accessToken = undefined;
        publish({ status: isUnauthorized(error) ? 'guest' : 'unavailable' });
    }

    function restore() {
        if (restoration) {
            return restoration;
        }

        if (current.status === 'guest' || current.status === 'authenticated') {
            return Promise.resolve();
        }

        restoration = Promise.resolve()
            .then(async () => {
                publish({ status: 'checking' });

                try {
                    await refreshToken();
                    publish({ status: 'authenticated', user: await api.getUser() });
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

        try {
            publish({ status: 'authenticated', user: await api.getUser() });
        } catch (error) {
            accessToken = undefined;
            throw error;
        }
    }

    return {
        subscribe: (listener: () => void) => {
            subscribers.add(listener);

            return () => {
                subscribers.delete(listener);
            };
        },
        getSnapshot: () => current,
        restore,
        signIn,
        apiAuthorization: {
            getAccessToken: () => accessToken,
            refreshAccessToken: refreshToken,
            onAuthorizationFailure: (error) => {
                if (current.status === 'authenticated') {
                    loseSession(error);
                }
            },
        } satisfies ApiAuthorization,
    };
}

export const authSession = createAuthSession(authApi);
