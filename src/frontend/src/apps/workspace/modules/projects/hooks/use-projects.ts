import { useQuery } from '@tanstack/react-query';
import { useEffect } from 'react';
import { useUrlPagination } from '@/shared/pagination';
import { projectsQuery } from '../queries';

export function useProjects() {
    const { params, setPage, setPageSize } = useUrlPagination();
    const query = useQuery(projectsQuery(params));
    const meta = query.data?.meta;
    const outOfRange = meta !== undefined && meta.page > meta.pageCount;
    const correctPage =
        outOfRange && query.isSuccess && !query.isFetching && !query.isPlaceholderData
            ? meta.pageCount
            : undefined;

    useEffect(() => {
        if (correctPage !== undefined) {
            setPage(correctPage, { replace: true });
        }
    }, [correctPage, setPage]);

    return { query, params, setPage, setPageSize, outOfRange };
}
