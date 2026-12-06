import { z } from 'zod';

export const nameFields = [
    {
        name: 'first_name',
        label: 'First name',
        placeholder: 'e.g. Sofia',
        autoComplete: 'given-name',
    },
    {
        name: 'last_name',
        label: 'Last name',
        placeholder: 'e.g. Chen',
        autoComplete: 'family-name',
    },
] as const;

function nameSchema(required: string) {
    return z
        .string()
        .trim()
        .min(1, required)
        .refine((value) => Array.from(value).length <= 100, 'Use 100 characters or fewer.')
        .refine((value) => !value.includes('\0'), 'Names can’t contain a null character.');
}

export const userNamesSchema = z.object({
    first_name: nameSchema('Enter your first name.'),
    last_name: nameSchema('Enter your last name.'),
});
