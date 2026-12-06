import { Box, LoaderCircle, Plus } from 'lucide-react';
import type { ReactNode } from 'react';
import { Link, useLocation, useNavigate } from 'react-router';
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
import { ProjectCreatedToast, ProjectsSkeleton } from '../../components';
import { useProjects } from '../../hooks';
import { newProjectPath } from '../../routes';
import './styles.css';

const pageSizes = [10, 20, 25, 50, 100];

interface ProjectsPageProps {
    renderWorkspace: (content: ReactNode) => ReactNode;
    renderError: (error: unknown, retry: () => void, retrying: boolean) => ReactNode;
}

export function ProjectsPage({ renderWorkspace, renderError }: ProjectsPageProps) {
    const { query, params, setPage, setPageSize, outOfRange } = useProjects();
    const location = useLocation();
    const navigate = useNavigate();
    const navigationState: unknown = location.state;
    const createdProjectName =
        navigationState &&
        typeof navigationState === 'object' &&
        'createdProjectName' in navigationState &&
        typeof navigationState.createdProjectName === 'string'
            ? navigationState.createdProjectName
            : undefined;
    const data = outOfRange ? undefined : query.data;
    const loading = !data || query.isPlaceholderData;

    if (query.isError) {
        return renderError(
            query.error,
            () => {
                void query.refetch();
            },
            query.isFetching,
        );
    }

    return renderWorkspace(
        <section className="workspace-projects" aria-labelledby="projects-title">
            <header className="workspace-projects-heading">
                <h1 id="projects-title">All projects</h1>
                <Button className="workspace-projects-create" asChild>
                    <Link to={newProjectPath} state={{ projectsSearch: location.search }}>
                        <Plus aria-hidden="true" />
                        New project
                    </Link>
                </Button>
            </header>
            <div className="workspace-projects-panel" data-skeleton={!data || undefined}>
                <Table aria-label="Projects" aria-busy={loading}>
                    <TableHeader>
                        <TableRow>
                            <TableHead scope="col">Project</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {data ? (
                            data.items.map(({ id, name }) => (
                                <TableRow key={id}>
                                    <TableCell>
                                        <div className="workspace-projects-item">
                                            <IconTile icon={Box} />
                                            <strong>{name}</strong>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))
                        ) : (
                            <ProjectsSkeleton pageSize={params.pageSize} />
                        )}
                        {data?.items.length === 0 && (
                            <TableRow>
                                <TableCell className="workspace-projects-state">
                                    No projects yet.
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
                {data && query.isPlaceholderData && (
                    <p className="workspace-projects-page-loading" role="status">
                        <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                        Loading page {params.page}…
                    </p>
                )}
                <TablePagination
                    {...(data?.meta ?? { ...params, total: 0, pageCount: 0 })}
                    pageSizes={pageSizes}
                    labels={{ singular: 'project', plural: 'projects' }}
                    disabled={query.isPlaceholderData}
                    loadingLabel={data ? undefined : 'Loading projects…'}
                    onPageChange={setPage}
                    onPageSizeChange={setPageSize}
                />
            </div>
            {createdProjectName && (
                <ProjectCreatedToast
                    name={createdProjectName}
                    onDismiss={() => {
                        const { pathname, search, hash } = location;
                        void navigate({ pathname, search, hash }, { replace: true });
                    }}
                />
            )}
        </section>,
    );
}
