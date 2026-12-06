import { z } from 'zod';

export const projectNameSchema = z
    .string()
    .trim()
    .min(1, 'Enter a project name.')
    .refine((name) => Array.from(name).length <= 255, 'Use 255 characters or fewer.')
    .refine((name) => !name.includes('\0'), 'Project name can’t contain a null character.');
