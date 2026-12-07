import { z } from 'zod';

// Check the address shape locally and leave the detailed email rules to the API.
const emailShape = /^(?:".+"|[^\s@"]+)@(?:[^\s@]+\.[^\s@]+|\[[^\s@]+\])$/;
const email = z
    .string()
    .trim()
    .min(1, 'Enter your email address.')
    .max(255, 'Email must be at most 255 characters.')
    .pipe(z.email({ pattern: emailShape, error: 'Enter a valid email address.' }));
const requiredPassword = z.string().min(1, 'Enter your password.');

export const signInSchema = z.object({ email, password: requiredPassword });
export const signInFormSchema = signInSchema.extend({ passwordConfirmation: z.string() });

export const signUpSchema = z
    .object({
        email,
        password: requiredPassword
            .refine(
                (value) => Array.from(value).length >= 8,
                'Choose a longer, less predictable password.',
            )
            .refine(
                (value) => new TextEncoder().encode(value).length <= 72,
                'Use a password of at most 72 bytes.',
            )
            .refine((value) => !value.includes('\0'), 'Password cannot contain a null character.'),
        passwordConfirmation: z.string().min(1, 'Confirm your password.'),
    })
    .refine(({ password, passwordConfirmation }) => password === passwordConfirmation, {
        path: ['passwordConfirmation'],
        error: 'Passwords must match.',
    });
