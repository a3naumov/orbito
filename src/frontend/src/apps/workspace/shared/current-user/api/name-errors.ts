import { isAxiosError } from 'axios';
import { z } from 'zod';
import type { UserNames } from './current-user-api';

export type NameErrors = Partial<Record<keyof UserNames | 'form', string | undefined>>;

const errorMessages = z.array(z.string().min(1)).optional();
const validationError = z.object({
    error: z.object({
        message: z.string().min(1),
        details: z.object({ first_name: errorMessages, last_name: errorMessages }).optional(),
    }),
});

export function readNameErrors(error: unknown, fallback: string): NameErrors {
    if (isAxiosError(error) && error.response?.status === 422) {
        const validation = validationError.safeParse(error.response.data).data?.error;
        const firstName = validation?.details?.first_name?.join(' ');
        const lastName = validation?.details?.last_name?.join(' ');

        return firstName || lastName
            ? { first_name: firstName, last_name: lastName }
            : { form: validation?.message ?? fallback };
    }

    return { form: fallback };
}
