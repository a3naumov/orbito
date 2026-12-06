import { Box, LoaderCircle, Plus } from 'lucide-react';
import { useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { Link, useLocation, useNavigate } from 'react-router';
import { z } from 'zod';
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
import {
    ArchiveProjectDialog,
    ProjectActions,
    ProjectsSkeleton,
    ProjectToast,
} from '../../components';
import { useProjects } from '../../hooks';
import { editProjectPath, newProjectPath } from '../../routes';
import './styles.css';

const pageSizes = [10, 20, 25, 50, 100];
const noticeState = z.object({
    projectNotice: z.discriminatedUnion('kind', [
        z.object({ kind: z.literal('created'), name: z.string(), projectId: z.guid().optional() }),
        z.object({ kind: z.literal('archived'), name: z.string() }),
    ]),
});

interface ProjectsPageProps {
    renderWorkspace: (content: ReactNode) => ReactNode;
    renderError: (error: unknown, retry: () => void, retrying: boolean) => ReactNode;
}

export function ProjectsPage({ renderWorkspace, renderError }: ProjectsPageProps) {
    const { query, params, setPage, setPageSize, outOfRange } = useProjects();
    const location = useLocation();
    const navigate = useNavigate();
    const [notice, setNotice] = useState(
        () => noticeState.safeParse(location.state).data?.projectNotice,
    );
    const [archiveTarget, setArchiveTarget] = useState<{
        id: string;
        name: string;
        trigger: HTMLButtonElement | null;
    }>();
    const heading = useRef<HTMLHeadingElement>(null);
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
                <h1 id="projects-title" ref={heading} tabIndex={-1}>
                    All projects
                </h1>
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
                            <TableHead scope="col" className="workspace-projects-key">
                                Key
                            </TableHead>
                            <TableHead scope="col" className="workspace-projects-actions">
                                <span className="sr-only">Actions</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {data ? (
                            data.items.map(({ id, name, key, description }) => {
                                const project = (
                                    <>
                                        <IconTile icon={Box} />
                                        <div className="workspace-projects-identity">
                                            <strong>{name}</strong>
                                            {description && <p>{description}</p>}
                                        </div>
                                    </>
                                );

                                return (
                                    <TableRow key={id}>
                                        <TableCell>
                                            {query.isPlaceholderData ? (
                                                <div className="workspace-projects-item">
                                                    {project}
                                                </div>
                                            ) : (
                                                <Link
                                                    className="workspace-projects-item"
                                                    to={editProjectPath(id)}
                                                    state={{ projectsSearch: location.search }}
                                                >
                                                    {project}
                                                </Link>
                                            )}
                                        </TableCell>
                                        <TableCell className="workspace-projects-key">
                                            <span className="workspace-projects-key-badge">
                                                {key}
                                            </span>
                                        </TableCell>
                                        <TableCell className="workspace-projects-actions">
                                            <ProjectActions
                                                id={id}
                                                name={name}
                                                listSearch={location.search}
                                                disabled={query.isPlaceholderData}
                                                onArchive={(trigger) => {
                                                    setArchiveTarget({ id, name, trigger });
                                                }}
                                            />
                                        </TableCell>
                                    </TableRow>
                                );
                            })
                        ) : (
                            <ProjectsSkeleton pageSize={params.pageSize} />
                        )}
                        {data?.items.length === 0 && (
                            <TableRow>
                                <TableCell className="workspace-projects-state" colSpan={3}>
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
            {archiveTarget && (
                <ArchiveProjectDialog
                    project={archiveTarget}
                    onClose={() => setArchiveTarget(undefined)}
                    onArchived={() => {
                        setArchiveTarget(undefined);
                        setNotice({ kind: 'archived', name: archiveTarget.name });
                    }}
                    onRestoreFocus={(archived) => {
                        if (!archived && archiveTarget.trigger?.isConnected) {
                            archiveTarget.trigger.focus();
                        } else {
                            heading.current?.focus();
                        }
                    }}
                />
            )}
            {notice && (
                <ProjectToast
                    key={`${notice.kind}:${notice.name}`}
                    kind={notice.kind}
                    name={notice.name}
                    {...(notice.kind === 'created' &&
                        notice.projectId && {
                            editLink: {
                                to: editProjectPath(notice.projectId),
                                listSearch: location.search,
                            },
                        })}
                    onDismiss={() => {
                        setNotice(undefined);

                        if (noticeState.safeParse(location.state).success) {
                            const { pathname, search, hash } = location;
                            void navigate({ pathname, search, hash }, { replace: true });
                        }
                    }}
                />
            )}
        </section>,
    );
}
