import { isAxiosError } from 'axios';
import { z } from 'zod';
import type { ProjectDetails } from './project-schema';

type ProjectErrors = Partial<Record<keyof ProjectDetails | 'form', string | undefined>>;

const messages = z.array(z.string().min(1)).optional();

const validationError = z.object({
    error: z.object({
        message: z.string().min(1),
        details: z.object({ name: messages, key: messages, description: messages }).optional(),
    }),
});

export function readProjectErrors(error: unknown, fallback: string): ProjectErrors {
    if (isAxiosError(error) && error.response?.status === 422) {
        const validation = validationError.safeParse(error.response.data).data?.error;
        const name = validation?.details?.name?.join(' ');
        const key = validation?.details?.key?.join(' ');
        const description = validation?.details?.description?.join(' ');

        return name || key || description
            ? { name, key, description }
            : { form: validation?.message ?? fallback };
    }

    return { form: fallback };
}
