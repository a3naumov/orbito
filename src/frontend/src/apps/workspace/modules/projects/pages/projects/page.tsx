import { Box, LoaderCircle } from 'lucide-react';
import { TablePagination } from '@/shared/pagination';
import {
    Button,
    IconTile,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/ui';
import { useProjects } from '../../hooks';
import './styles.css';

const pageSizes = [10, 20, 25, 50, 100];

export function ProjectsPage() {
    const { query, setPage, setPageSize, outOfRange } = useProjects();
    const { data } = query;
    const loading = !query.isError && (query.isPending || query.isPlaceholderData || outOfRange);

    return (
        <section className="workspace-projects" aria-labelledby="projects-title">
            <header className="workspace-projects-heading">
                <h1 id="projects-title">All projects</h1>
                {loading && (
                    <p className="workspace-projects-loading" role="status">
                        <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                        Loading projects…
                    </p>
                )}
            </header>
            <div className="workspace-projects-panel" aria-busy={loading}>
                {query.isError ? (
                    <div className="workspace-projects-state">
                        <p role="alert">We could not load your projects.</p>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => {
                                void query.refetch();
                            }}
                        >
                            Try again
                        </Button>
                    </div>
                ) : data && !outOfRange ? (
                    <>
                        <Table aria-label="Projects">
                            <TableHeader>
                                <TableRow>
                                    <TableHead scope="col">Project</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {data.items.map(({ id, name }) => (
                                    <TableRow key={id}>
                                        <TableCell>
                                            <div className="workspace-projects-item">
                                                <IconTile icon={Box} />
                                                <strong>{name}</strong>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                                {data.items.length === 0 && (
                                    <TableRow>
                                        <TableCell className="workspace-projects-state">
                                            No projects yet.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                        <TablePagination
                            {...data.meta}
                            pageSizes={pageSizes}
                            labels={{ singular: 'project', plural: 'projects' }}
                            disabled={query.isPlaceholderData}
                            onPageChange={setPage}
                            onPageSizeChange={setPageSize}
                        />
                    </>
                ) : null}
            </div>
        </section>
    );
}
