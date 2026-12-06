import { describe, expect, it } from 'vitest';
import { z } from 'zod';
import { paginatedResponse } from '@/shared/pagination';
import { pageItems } from '../../src/shared/pagination/components/table-pagination/page-items';
import { readPaginationParams } from '../../src/shared/pagination/hooks/read-pagination-params';

describe('Pagination items', () => {
    it('lists all pages for short ranges', () => {
        expect(pageItems(1, 0)).toEqual([]);
        expect(pageItems(1, 1)).toEqual([1]);
        expect(pageItems(4, 7)).toEqual([1, 2, 3, 4, 5, 6, 7]);
    });

    it('collapses distant pages at the beginning, middle, and end', () => {
        expect(pageItems(4, 12)).toEqual([1, 2, 3, 4, 5, 'end-gap', 12]);
        expect(pageItems(6, 12)).toEqual([1, 'start-gap', 5, 6, 7, 'end-gap', 12]);
        expect(pageItems(9, 12)).toEqual([1, 'start-gap', 8, 9, 10, 11, 12]);
    });
});

describe('Pagination parameters and responses', () => {
    it.each([
        '',
        'page=0&per_page=-1',
        'page=2147483648&per_page=101',
        'page=2.5&per_page=foo',
        'page=1e2&per_page=1e1',
    ])('uses defaults for missing or invalid parameters %s', (search) => {
        expect(readPaginationParams(new URLSearchParams(search))).toEqual({
            page: 1,
            pageSize: 20,
        });
    });

    it('accepts backend-supported sizes outside the selector presets', () => {
        expect(readPaginationParams(new URLSearchParams('page=3&per_page=17'))).toEqual({
            page: 3,
            pageSize: 17,
        });
    });

    it('decodes items and metadata including an empty out-of-range page', () => {
        const schema = paginatedResponse(z.object({ name: z.string() }));
        const meta = { current_page: 3, per_page: 20, total: 29, last_page: 2 };
        expect(schema.parse({ data: [], meta })).toEqual({
            items: [],
            meta: { page: 3, pageSize: 20, total: 29, pageCount: 2 },
        });
        expect(schema.safeParse({ data: [{ name: 123 }], meta }).success).toBe(false);
        expect(schema.safeParse({ data: [], meta: { ...meta, per_page: 101 } }).success).toBe(
            false,
        );
        expect(schema.safeParse({ data: [], meta: { ...meta, total: -1 } }).success).toBe(false);
    });
});
