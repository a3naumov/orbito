import { z } from 'zod';

export function uppercaseProjectKey(value: string) {
    return value.replace(/[a-z]/g, (letter) => letter.toUpperCase());
}

export function suggestProjectKey(name: string) {
    const words = name
        .normalize('NFKD')
        .replace(/\p{M}/gu, '')
        .match(/[A-Za-z][A-Za-z0-9]*/g);
    const [first = ''] = words ?? [];
    const candidate =
        words && words.length > 1
            ? words
                  .map((word) => word[0])
                  .join('')
                  .slice(0, 10)
            : first.slice(0, 3);

    return candidate.length >= 2 ? uppercaseProjectKey(candidate) : '';
}

export const projectFormSchema = z.object({
    name: z
        .string()
        .trim()
        .min(1, 'Enter a project name.')
        .refine((name) => Array.from(name).length <= 255, 'Use 255 characters or fewer.')
        .refine((name) => !name.includes('\0'), 'Project name can’t contain a null character.'),
    key: z
        .string()
        .trim()
        .min(1, 'Enter a key.')
        .transform(uppercaseProjectKey)
        .refine(
            (key) => /^[A-Z][A-Z0-9]{1,9}$/.test(key),
            'Use 2 to 10 letters and digits, starting with a letter.',
        ),
    description: z
        .string()
        .trim()
        .refine(
            (description) => Array.from(description).length <= 2000,
            'Use 2,000 characters or fewer.',
        )
        .refine(
            (description) => !description.includes('\0'),
            'Description can’t contain a null character.',
        )
        .transform((description) => description || null),
});

export type ProjectDraft = z.input<typeof projectFormSchema>;
