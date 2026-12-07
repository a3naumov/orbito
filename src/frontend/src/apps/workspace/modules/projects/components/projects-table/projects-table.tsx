import { FlexRender, functionalUpdate, useTable } from '@tanstack/react-table';
import { LoaderCircle } from 'lucide-react';
import { useMemo } from 'react';
import { TablePagination } from '@/shared/pagination';
import type { PaginationParams } from '@/shared/pagination';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/shared/ui';
import type { listProjects, Project } from '../../api';
import { ProjectsSkeleton } from '../projects-skeleton';
import { projectColumnClasses, projectColumns, projectTableFeatures } from './project-columns';
import type { ProjectArchiveTarget } from './project-columns';
import './styles.css';

const pageSizes = [10, 20, 25, 50, 100];
const emptyRows: Project[] = [];

interface ProjectsTableProps {
    data: Awaited<ReturnType<typeof listProjects>> | undefined;
    params: PaginationParams;
    showingPreviousPage: boolean;
    listSearch: string;
    onPageChange: (page: number) => void;
    onPageSizeChange: (pageSize: number) => void;
    onArchive: (target: ProjectArchiveTarget) => void;
}

export function ProjectsTable({
    data,
    params,
    showingPreviousPage,
    listSearch,
    onPageChange,
    onPageSizeChange,
    onArchive,
}: ProjectsTableProps) {
    const columns = useMemo(
        () => projectColumns(listSearch, showingPreviousPage, onArchive),
        [listSearch, showingPreviousPage, onArchive],
    );
    const pagination = { pageIndex: params.page - 1, pageSize: params.pageSize };
    const table = useTable({
        features: projectTableFeatures,
        data: data?.items ?? emptyRows,
        columns,
        getRowId: (project) => project.id,
        manualPagination: true,
        rowCount: data?.meta.total ?? 0,
        state: { pagination },
        onPaginationChange: (updater) => {
            const next = functionalUpdate(updater, pagination);

            if (next.pageSize !== pagination.pageSize) {
                onPageSizeChange(next.pageSize);
            } else {
                onPageChange(next.pageIndex + 1);
            }
        },
    });
    const rows = table.getRowModel().rows;

    return (
        <div className="workspace-projects-panel" data-skeleton={!data || undefined}>
            <Table aria-label="Projects" aria-busy={!data || showingPreviousPage}>
                <TableHeader>
                    {table.getHeaderGroups().map((group) => (
                        <TableRow key={group.id}>
                            {group.headers.map((header) => (
                                <TableHead
                                    key={header.id}
                                    scope="col"
                                    className={projectColumnClasses[header.column.id]}
                                >
                                    <FlexRender header={header} />
                                </TableHead>
                            ))}
                        </TableRow>
                    ))}
                </TableHeader>
                <TableBody>
                    {data ? (
                        rows.map((row) => (
                            <TableRow key={row.id}>
                                {row.getAllCells().map((cell) => (
                                    <TableCell
                                        key={cell.id}
                                        className={projectColumnClasses[cell.column.id]}
                                    >
                                        <FlexRender cell={cell} />
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))
                    ) : (
                        <ProjectsSkeleton pageSize={params.pageSize} />
                    )}
                    {data && rows.length === 0 && (
                        <TableRow>
                            <TableCell
                                className="workspace-projects-state"
                                colSpan={table.getAllLeafColumns().length}
                            >
                                No projects yet.
                            </TableCell>
                        </TableRow>
                    )}
                </TableBody>
            </Table>
            {data && showingPreviousPage && (
                <p className="workspace-projects-page-loading" role="status">
                    <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                    Loading page {params.page}…
                </p>
            )}
            <TablePagination
                {...(data?.meta ?? { ...params, total: 0, pageCount: 0 })}
                pageSizes={pageSizes}
                labels={{ singular: 'project', plural: 'projects' }}
                disabled={showingPreviousPage}
                loadingLabel={data ? undefined : 'Loading projects…'}
                onPageChange={(page) => table.setPageIndex(page - 1)}
                onPageSizeChange={table.setPageSize}
            />
        </div>
    );
}
