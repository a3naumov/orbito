import { isAxiosError } from 'axios';
import { z } from 'zod';
import { apiClient } from '@/shared/api';
import { projectSchema } from './project-schema';

const createProjectResponse = z.object({ data: projectSchema });
type CreateProjectResponse = z.input<typeof createProjectResponse>;

const validationError = z.object({
    error: z.object({
        message: z.string().min(1),
        details: z.object({ name: z.array(z.string().min(1)).optional() }).optional(),
    }),
});

export async function createProject(input: { name: string }) {
    const { data } = await apiClient.post<CreateProjectResponse>('/projects', input);

    return createProjectResponse.parse(data).data;
}

export function readCreateProjectError(error: unknown): { name?: string; form?: string } {
    const fallback = 'Couldn’t create the project. Try again.';

    if (isAxiosError(error) && error.response?.status === 422) {
        const details = validationError.safeParse(error.response.data).data?.error;
        const name = details?.details?.name?.join(' ');

        return name ? { name } : { form: details?.message ?? fallback };
    }

    return { form: fallback };
}
