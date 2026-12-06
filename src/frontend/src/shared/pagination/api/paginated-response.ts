import { z } from 'zod';
import { maxPage, maxPageSize } from '../contracts';

export function paginatedResponse<ItemSchema extends z.ZodType>(itemSchema: ItemSchema) {
    const pageMeta = z.object({
        current_page: z.int().min(1).max(maxPage),
        per_page: z.int().min(1).max(maxPageSize),
        total: z.int().nonnegative(),
        last_page: z.int().min(1),
    });

    return z.object({ data: z.array(itemSchema), meta: pageMeta }).transform(({ data, meta }) => ({
        items: data,
        meta: {
            page: meta.current_page,
            pageSize: meta.per_page,
            total: meta.total,
            pageCount: meta.last_page,
        },
    }));
}
