import { z } from 'zod';

export const projectSchema = z.object({
    id: z.string().min(1),
    name: z.string().min(1),
    key: z.string().min(1),
    description: z.string().nullable(),
    user_id: z.string().min(1),
});

export const projectResponse = z.object({ data: projectSchema });
export type ProjectResponse = z.input<typeof projectResponse>;
export type Project = z.output<typeof projectSchema>;
export type ProjectDetails = Pick<Project, 'name' | 'key' | 'description'>;
