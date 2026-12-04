import { useEffect, useSyncExternalStore } from 'react';
import { authSession } from './auth-session';

export function useAuthSession() {
    const session = useSyncExternalStore(authSession.subscribe, authSession.getSnapshot);
    useEffect(() => {
        void authSession.restore();
    }, []);

    return session;
}
