import { useState } from 'react';

export function useTablePagination<T>(items: readonly T[]) {
    const [requestedPage, setPage] = useState(1);
    const [pageSize, setPageSize] = useState(10);
    const pageCount = Math.ceil(items.length / pageSize);
    const page = Math.min(requestedPage, Math.max(1, pageCount));
    const start = (page - 1) * pageSize;

    function changePageSize(size: number) {
        setPageSize(size);
        setPage(1);
    }

    return {
        page,
        pageSize,
        pageCount,
        setPage,
        changePageSize,
        pageRows: items.slice(start, start + pageSize),
    };
}
