import { isAxiosError } from 'axios';
import { z } from 'zod';

const validationError = z.object({
    error: z.object({
        message: z.string().min(1),
        details: z.object({ name: z.array(z.string().min(1)).optional() }).optional(),
    }),
});

export function readProjectNameError(
    error: unknown,
    fallback: string,
): { name?: string; form?: string } {
    if (isAxiosError(error) && error.response?.status === 422) {
        const details = validationError.safeParse(error.response.data).data?.error;
        const name = details?.details?.name?.join(' ');

        return name ? { name } : { form: details?.message ?? fallback };
    }

    return { form: fallback };
}
