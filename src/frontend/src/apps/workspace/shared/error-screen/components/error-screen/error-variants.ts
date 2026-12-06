import { KeyRound, Lock, Search, Server, Timer, TriangleAlert, WifiOff } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ErrorStatus } from '../../contracts';

export type RecoveryAction = 'projects' | 'back' | 'retry' | 'sign-in' | 'switch-account';

interface ErrorVariant {
    icon: LucideIcon;
    title: string;
    description: string;
    actions: readonly [RecoveryAction, RecoveryAction?];
}

export const errorVariants: Record<ErrorStatus, ErrorVariant> = {
    401: {
        icon: KeyRound,
        title: 'Your session expired',
        description: 'Sign in again to continue to your workspace.',
        actions: ['sign-in'],
    },
    403: {
        icon: Lock,
        title: 'Access restricted',
        description: 'Your account doesn’t have access to this project or task.',
        actions: ['projects', 'switch-account'],
    },
    404: {
        icon: Search,
        title: 'Page not found',
        description: 'The link may be out of date, or the page may have moved.',
        actions: ['projects', 'back'],
    },
    429: {
        icon: Timer,
        title: 'Too many requests',
        description: 'Wait a moment before submitting another request.',
        actions: ['retry', 'back'],
    },
    500: {
        icon: TriangleAlert,
        title: 'Something went wrong',
        description: 'Orbito couldn’t complete your request. Try again in a moment.',
        actions: ['retry', 'projects'],
    },
    503: {
        icon: Server,
        title: 'Service unavailable',
        description: 'Try again in a few minutes to reconnect to your workspace.',
        actions: ['retry'],
    },
    offline: {
        icon: WifiOff,
        title: 'You’re offline',
        description: 'Reconnect to the internet, then try again.',
        actions: ['retry'],
    },
};
