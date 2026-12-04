import { describe, expect, it } from 'vitest';
import { pageItems } from '../../src/apps/demo/modules/projects/components/table-pagination/page-items';

describe('Demo pagination items', () => {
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
