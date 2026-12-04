import axios from 'axios';
import { z } from 'zod';

export interface AuthErrors {
    email?: string;
    password?: string;
    passwordConfirmation?: string;
    form?: string;
}

const fieldErrors = z.record(z.string(), z.array(z.string()));
const apiError = z.object({
    error: z.object({
        code: z.string(),
        message: z.string(),
        details: fieldErrors.optional(),
    }),
});
const jwtError = z.object({ message: z.string(), errors: fieldErrors.optional() });

export function readAuthErrors(error: unknown, mode: 'sign-in' | 'sign-up'): AuthErrors {
    const fallback =
        mode === 'sign-in'
            ? 'We could not sign you in. Please try again.'
            : 'We could not create your account. Please try again.';

    if (!axios.isAxiosError<unknown>(error)) {
        return { form: fallback };
    }

    const status = error.response?.status;
    const api = apiError.safeParse(error.response?.data).data?.error;
    const jwt = jwtError.safeParse(error.response?.data).data;

    if (status === 422) {
        const fields = api?.details ?? jwt?.errors;
        const email = fields?.['email']?.join(' ');
        const password = fields?.['password']?.join(' ');

        return {
            ...(email && { email }),
            ...(password && { password }),
            ...(!email && !password && { form: api?.message ?? jwt?.message ?? fallback }),
        };
    }

    if (status === 409 && api?.code === 'email_already_exists') {
        return { email: api.message };
    }

    if (status === 401 && mode === 'sign-in') {
        return { form: 'Email or password is incorrect.' };
    }

    if (status === 429) {
        return { form: 'Too many requests. Please wait and try again.' };
    }

    if (!status) {
        return { form: 'We could not reach the server. Please try again.' };
    }

    return { form: fallback };
}
