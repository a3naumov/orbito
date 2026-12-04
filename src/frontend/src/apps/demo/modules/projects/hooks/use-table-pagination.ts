import { useState } from 'react';

export function useTablePagination<T>(items: readonly T[]) {
    const [requestedPage, setPage] = useState(1);
    const [pageSize, setPageSize] = useState(10);
    const page = Math.min(requestedPage, Math.max(1, Math.ceil(items.length / pageSize)));
    const start = (page - 1) * pageSize;

    function changePageSize(size: number) {
        setPageSize(size);
        setPage(1);
    }

    return {
        page,
        pageSize,
        setPage,
        changePageSize,
        pageRows: items.slice(start, start + pageSize),
    };
}
