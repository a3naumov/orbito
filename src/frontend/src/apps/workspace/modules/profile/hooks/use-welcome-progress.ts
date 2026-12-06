import { useState } from 'react';
import { z } from 'zod';
import type { CurrentUser } from '@/apps/workspace/shared/current-user';
import type { WelcomeProgress } from '../contracts';

const progressSchema = z.discriminatedUnion('step', [
    z.object({ step: z.literal('name') }),
    z.object({ step: z.literal('first-project') }),
    z.object({
        step: z.literal('project-ready'),
        project: z.object({ id: z.guid(), name: z.string().min(1), key: z.string().min(1) }),
    }),
]);

function storageKey(id: string) {
    return `orbito-workspace-welcome:${id}`;
}

function readProgress(id: string) {
    try {
        const stored = localStorage.getItem(storageKey(id));

        return stored ? (progressSchema.safeParse(JSON.parse(stored)).data ?? null) : null;
    } catch {
        return null;
    }
}

export function useWelcomeProgress(user: CurrentUser | undefined) {
    const [local, setLocal] = useState<{ id: string; progress: WelcomeProgress | null }>();
    const stored = user && (local?.id === user.id ? local.progress : readProgress(user.id));
    const progress: WelcomeProgress | null =
        user && (!user.first_name || !user.last_name) ? { step: 'name' } : (stored ?? null);

    function setProgress(next: WelcomeProgress | null) {
        if (!user) {
            return;
        }

        setLocal({ id: user.id, progress: next });

        try {
            const key = storageKey(user.id);

            if (next) {
                localStorage.setItem(key, JSON.stringify(next));
            } else {
                localStorage.removeItem(key);
            }
        } catch {
            // The current tab can still complete onboarding when browser storage is unavailable.
        }
    }

    return { progress, setProgress };
}
