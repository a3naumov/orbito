import { z } from 'zod';

export const projectSchema = z.object({
    id: z.string().min(1),
    name: z.string().min(1),
    user_id: z.string().min(1),
});
