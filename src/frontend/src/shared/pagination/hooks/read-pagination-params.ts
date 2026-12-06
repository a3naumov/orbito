import { defaultPagination, maxPage, maxPageSize } from '../contracts';
import type { PaginationParams } from '../contracts';

function positiveInteger(value: string | null, maximum: number, fallback: number) {
    if (!value || /\D/.test(value)) {
        return fallback;
    }

    const number = Number(value);

    return number >= 1 && number <= maximum ? number : fallback;
}

export function readPaginationParams(search: URLSearchParams): PaginationParams {
    return {
        page: positiveInteger(search.get('page'), maxPage, defaultPagination.page),
        pageSize: positiveInteger(search.get('per_page'), maxPageSize, defaultPagination.pageSize),
    };
}
