import { LogOut, UserRound } from 'lucide-react';
import { profilePath } from '@/apps/workspace/modules/profile';

export const accountMenuItems = [
    { id: 'profile', label: 'Profile', to: profilePath, icon: UserRound },
    { id: 'sign-out', label: 'Sign out', pendingLabel: 'Signing out…', icon: LogOut },
] as const;
