import { Plus } from 'lucide-react';
import { useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { Link, useLocation, useNavigate } from 'react-router';
import { z } from 'zod';
import { Button } from '@/shared/ui';
import { ArchiveProjectDialog, ProjectsTable, ProjectToast } from '../../components';
import type { ProjectArchiveTarget } from '../../components';
import { useProjects } from '../../hooks';
import { editProjectPath, newProjectPath } from '../../routes';
import './styles.css';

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
    const [archiveTarget, setArchiveTarget] = useState<ProjectArchiveTarget>();
    const heading = useRef<HTMLHeadingElement>(null);
    const data = outOfRange ? undefined : query.data;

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
            <ProjectsTable
                data={data}
                params={params}
                showingPreviousPage={query.isPlaceholderData}
                listSearch={location.search}
                onPageChange={setPage}
                onPageSizeChange={setPageSize}
                onArchive={setArchiveTarget}
            />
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
