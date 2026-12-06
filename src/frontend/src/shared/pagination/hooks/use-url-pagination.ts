import { useSearchParams } from 'react-router';
import { defaultPagination } from '../contracts';
import { readPaginationParams } from './read-pagination-params';

export function useUrlPagination() {
    const [search, setSearch] = useSearchParams();
    const params = readPaginationParams(search);

    function setPage(page: number, { replace = false } = {}) {
        if (page === params.page) {
            return;
        }

        setSearch(
            (previous) => {
                const next = new URLSearchParams(previous);
                next.set('page', String(page));

                return next;
            },
            { replace },
        );
    }

    function setPageSize(pageSize: number) {
        setSearch((previous) => {
            const next = new URLSearchParams(previous);
            next.set('page', String(defaultPagination.page));
            next.set('per_page', String(pageSize));

            return next;
        });
    }

    return { params, setPage, setPageSize };
}
