import { useEffect } from 'react';
import { useStore } from 'zustand';
import { authSession } from '../store';

export function useAuthSession() {
    const session = useStore(authSession.store);
    useEffect(() => {
        void authSession.restore();
    }, []);

    return session;
}
